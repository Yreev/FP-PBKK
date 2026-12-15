<?php

namespace App\Controllers;

use App\Libraries\CartService;
use App\Models\AddressModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusLogModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;
use App\Models\ShipmentModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class CheckoutController extends BaseController
{
    private CartService $cartService;
    private AddressModel $addressModel;
    private OrderModel $orderModel;
    private OrderItemModel $orderItemModel;
    private PaymentModel $paymentModel;
    private ShipmentModel $shipmentModel;
    private OrderStatusLogModel $logModel;
    private ProductModel $productModel;

    public function __construct()
    {
        $this->cartService    = new CartService();
        $this->addressModel   = new AddressModel();
        $this->orderModel     = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->paymentModel   = new PaymentModel();
        $this->shipmentModel  = new ShipmentModel();
        $this->logModel       = new OrderStatusLogModel();
        $this->productModel   = new ProductModel();
    }

    /**
     * Halaman checkout customer (BR-001: hanya customer login).
     */
    public function index(): string|RedirectResponse
    {
        $userId  = (int) session()->get('user_id');
        $summary = $this->cartService->getCartSummary($userId);

        if ($summary['items'] === []) {
            return redirect()->to(site_url('keranjang'))
                ->with('error', 'Keranjang belanja masih kosong. Tambahkan produk sebelum checkout.');
        }

        if ($summary['has_unavailable']) {
            return redirect()->to(site_url('keranjang'))
                ->with('error', 'Beberapa produk di keranjang melebihi stok atau tidak tersedia. Mohon sesuaikan terlebih dahulu.');
        }

        // Token sekali pakai untuk mencegah double submit checkout (PRD Section 13)
        $checkoutToken = bin2hex(random_bytes(16));
        session()->set('checkout_idempotency_token', $checkoutToken);

        $userModel = new UserModel();
        $account   = $userModel->select('id_user, name, email, phone, address')->find($userId);

        $data = array_merge(
            $this->baseViewData('Checkout Pesanan — ShopEase', 'keranjang'),
            [
                'cartItems'         => $summary['items'],
                'subtotal'          => $summary['subtotal'],
                'addresses'         => $this->addressModel->getByUser($userId),
                'account'           => $account,
                'shippingMethods'   => OrderModel::SHIPPING_METHODS,
                'paymentMethods'    => OrderModel::PAYMENT_METHODS,
                'freeShippingLimit' => OrderModel::FREE_SHIPPING_MIN_SUBTOTAL,
                'checkoutToken'     => $checkoutToken,
                'hideLayoutAlerts'  => true,
            ]
        );

        return view('frontend/checkout', $data);
    }

    /**
     * Proses pembuatan pesanan transaksional (BR-004, BR-005, BR-009, BR-010, AC-07, AC-08, AC-09).
     */
    public function process(): RedirectResponse
    {
        $userId = (int) session()->get('user_id');

        // Verifikasi & konsumsi token idempotensi untuk mencegah submit ganda
        $postedToken  = (string) $this->request->getPost('checkout_token');
        $sessionToken = (string) session()->get('checkout_idempotency_token');
        if ($postedToken === '' || $sessionToken === '' || ! hash_equals($sessionToken, $postedToken)) {
            return redirect()->to(site_url('checkout'))
                ->with('error', 'Sesi checkout telah kedaluwarsa atau pesanan sudah dikirim. Silakan periksa kembali.');
        }
        session()->remove('checkout_idempotency_token');

        $shippingMethod = trim((string) $this->request->getPost('shipping_method'));
        $paymentMethod  = trim((string) $this->request->getPost('payment_method'));
        $notes          = trim((string) $this->request->getPost('notes'));
        $addressIdInput = (int) ($this->request->getPost('id_address') ?? 0);

        if (! array_key_exists($shippingMethod, OrderModel::SHIPPING_METHODS)) {
            return redirect()->to(site_url('checkout'))->withInput()
                ->with('errors', ['shipping_method' => 'Metode pengiriman tidak valid.']);
        }

        if (! array_key_exists($paymentMethod, OrderModel::PAYMENT_METHODS)) {
            return redirect()->to(site_url('checkout'))->withInput()
                ->with('errors', ['payment_method' => 'Metode pembayaran tidak valid.']);
        }

        if (mb_strlen($notes) > 500) {
            return redirect()->to(site_url('checkout'))->withInput()
                ->with('errors', ['notes' => 'Catatan pesanan maksimal 500 karakter.']);
        }

        // Resolusi alamat pengiriman (alamat tersimpan milik user atau input baru)
        $shippingData = null;
        $resolvedAddressId = null;

        if ($addressIdInput > 0) {
            $savedAddress = $this->addressModel->findForUser($addressIdInput, $userId);
            if ($savedAddress === null) {
                return redirect()->to(site_url('checkout'))->withInput()
                    ->with('errors', ['id_address' => 'Alamat pengiriman yang dipilih tidak valid.']);
            }
            $resolvedAddressId = (int) $savedAddress['id_address'];
            $shippingData      = [
                'recipient_name'       => (string) $savedAddress['recipient_name'],
                'recipient_phone'      => (string) $savedAddress['phone'],
                'shipping_address'     => (string) $savedAddress['address'],
                'shipping_city'        => (string) $savedAddress['city'],
                'shipping_province'    => (string) $savedAddress['province'],
                'shipping_postal_code' => (string) $savedAddress['postal_code'],
            ];
        } else {
            $rules = [
                'recipient_name' => [
                    'rules'  => 'required|min_length[3]|max_length[100]',
                    'errors' => ['required' => 'Nama penerima wajib diisi.', 'min_length' => 'Nama penerima minimal 3 karakter.'],
                ],
                'recipient_phone' => [
                    'rules'  => 'required|min_length[8]|max_length[25]',
                    'errors' => ['required' => 'Nomor telepon penerima wajib diisi.'],
                ],
                'shipping_address' => [
                    'rules'  => 'required|min_length[10]|max_length[500]',
                    'errors' => ['required' => 'Alamat lengkap wajib diisi.', 'min_length' => 'Alamat minimal 10 karakter.'],
                ],
                'shipping_city' => [
                    'rules'  => 'required|min_length[2]|max_length[80]',
                    'errors' => ['required' => 'Kota/Kabupaten wajib diisi.'],
                ],
                'shipping_province' => [
                    'rules'  => 'required|min_length[2]|max_length[80]',
                    'errors' => ['required' => 'Provinsi wajib diisi.'],
                ],
                'shipping_postal_code' => [
                    'rules'  => 'required|min_length[4]|max_length[15]',
                    'errors' => ['required' => 'Kode pos wajib diisi.'],
                ],
            ];

            if (! $this->validate($rules)) {
                return redirect()->to(site_url('checkout'))->withInput()
                    ->with('errors', $this->validator->getErrors());
            }

            $shippingData = [
                'recipient_name'       => trim((string) $this->request->getPost('recipient_name')),
                'recipient_phone'      => trim((string) $this->request->getPost('recipient_phone')),
                'shipping_address'     => trim((string) $this->request->getPost('shipping_address')),
                'shipping_city'        => trim((string) $this->request->getPost('shipping_city')),
                'shipping_province'    => trim((string) $this->request->getPost('shipping_province')),
                'shipping_postal_code' => trim((string) $this->request->getPost('shipping_postal_code')),
            ];
        }

        $summary = $this->cartService->getCartSummary($userId);
        if ($summary['items'] === []) {
            return redirect()->to(site_url('keranjang'))
                ->with('error', 'Keranjang belanja kosong.');
        }

        $db = $this->orderModel->db;
        $db->transBegin();

        try {
            // Simpan alamat baru ke buku alamat jika diminta customer
            if ($resolvedAddressId === null && $this->request->getPost('save_address') === '1') {
                $hasExisting = $this->addressModel->where('id_user', $userId)->countAllResults() > 0;
                $resolvedAddressId = (int) $this->addressModel->insert([
                    'id_user'        => $userId,
                    'label'          => trim((string) ($this->request->getPost('address_label') ?: 'Alamat Pengiriman')),
                    'recipient_name' => $shippingData['recipient_name'],
                    'phone'          => $shippingData['recipient_phone'],
                    'address'        => $shippingData['shipping_address'],
                    'city'           => $shippingData['shipping_city'],
                    'province'       => $shippingData['shipping_province'],
                    'postal_code'    => $shippingData['shipping_postal_code'],
                    'is_default'     => $hasExisting ? 0 : 1,
                ], true);
            }

            // Re-validasi stok langsung dari DB & hitung ulang harga di backend (BR-004, BR-005, AC-07, AC-09)
            $orderItemsPayload = [];
            $subtotal          = 0.0;

            foreach ($summary['items'] as $cartItem) {
                $productId = (int) $cartItem['id_product'];
                $qty       = (int) $cartItem['quantity'];

                $liveProduct = $this->productModel->find($productId);
                if ($liveProduct === null || $liveProduct['status'] !== 'tersedia') {
                    throw new \RuntimeException('Produk "' . ($cartItem['product']['name'] ?? '#' . $productId) . '" sudah tidak tersedia.');
                }

                if ($qty < 1 || (int) $liveProduct['stock'] < $qty) {
                    throw new \RuntimeException('Stok produk "' . $liveProduct['name'] . '" tidak mencukupi (tersisa ' . $liveProduct['stock'] . ').');
                }

                // Kurangi stok secara atomik bersyarat untuk mencegah overselling
                if (! $this->productModel->decrementStockAtomically($productId, $qty)) {
                    throw new \RuntimeException('Stok produk "' . $liveProduct['name'] . '" baru saja berubah. Silakan periksa keranjang.');
                }

                $unitPrice    = round((float) $liveProduct['price'], 2);
                $lineSubtotal = round($unitPrice * $qty, 2);
                $subtotal    += $lineSubtotal;

                $orderItemsPayload[] = [
                    'id_product'   => $productId,
                    'product_name' => (string) $liveProduct['name'],
                    'price'        => $unitPrice,
                    'quantity'     => $qty,
                    'subtotal'     => $lineSubtotal,
                ];
            }

            $subtotal     = round($subtotal, 2);
            $shippingCost = OrderModel::calculateShippingCost($shippingMethod, $subtotal);
            $total        = round($subtotal + $shippingCost, 2);
            $orderNumber  = $this->orderModel->generateOrderNumber();

            $orderId = (int) $this->orderModel->insert([
                'id_user'              => $userId,
                'id_address'           => $resolvedAddressId,
                'order_number'         => $orderNumber,
                'recipient_name'       => $shippingData['recipient_name'],
                'recipient_phone'      => $shippingData['recipient_phone'],
                'shipping_address'     => $shippingData['shipping_address'],
                'shipping_city'        => $shippingData['shipping_city'],
                'shipping_province'    => $shippingData['shipping_province'],
                'shipping_postal_code' => $shippingData['shipping_postal_code'],
                'shipping_method'      => $shippingMethod,
                'subtotal'             => $subtotal,
                'shipping_cost'        => $shippingCost,
                'total'                => $total,
                'order_status'         => OrderModel::STATUS_PENDING_PAYMENT,
                'notes'                => $notes !== '' ? $notes : null,
            ], true);

            foreach ($orderItemsPayload as $itemRow) {
                $itemRow['id_order'] = $orderId;
                $this->orderItemModel->insert($itemRow);
            }

            $this->paymentModel->insert([
                'id_order'       => $orderId,
                'method'         => $paymentMethod,
                'amount'         => $total,
                'payment_status' => PaymentModel::STATUS_UNPAID,
            ]);

            $this->shipmentModel->insert([
                'id_order'        => $orderId,
                'shipment_status' => ShipmentModel::STATUS_PENDING,
            ]);

            $this->logModel->record(
                $orderId,
                $userId,
                'customer',
                'order',
                null,
                OrderModel::STATUS_PENDING_PAYMENT,
                'Pesanan ' . $orderNumber . ' dibuat melalui checkout.'
            );

            $this->cartService->clearCart($userId);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyelesaikan transaksi database.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            return redirect()->to(site_url('keranjang'))
                ->with('error', $e->getMessage());
        }

        return redirect()->to(site_url('pesanan/' . $orderNumber))
            ->with('success', 'Pesanan ' . $orderNumber . ' berhasil dibuat! Silakan lakukan pembayaran dan unggah bukti transfer.');
    }
}
