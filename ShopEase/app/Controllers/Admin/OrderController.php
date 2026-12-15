<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusLogModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;
use App\Models\ShipmentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class OrderController extends BaseController
{
    private OrderModel $orderModel;
    private OrderItemModel $orderItemModel;
    private PaymentModel $paymentModel;
    private ShipmentModel $shipmentModel;
    private OrderStatusLogModel $logModel;
    private ProductModel $productModel;

    public function __construct()
    {
        $this->orderModel     = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->paymentModel   = new PaymentModel();
        $this->shipmentModel  = new ShipmentModel();
        $this->logModel       = new OrderStatusLogModel();
        $this->productModel   = new ProductModel();
    }

    /**
     * Daftar pesanan untuk Administrator & Operator (FR-015, FR-016).
     */
    public function index(): string
    {
        $search        = trim((string) $this->request->getGet('q'));
        $orderStatus   = trim((string) $this->request->getGet('order_status'));
        $paymentStatus = trim((string) $this->request->getGet('payment_status'));

        $query = $this->orderModel
            ->select('orders.*, users.name AS customer_name, users.email AS customer_email, payments.payment_status, payments.method AS payment_method, shipments.shipment_status, shipments.courier, shipments.tracking_number')
            ->join('users', 'users.id_user = orders.id_user')
            ->join('payments', 'payments.id_order = orders.id_order', 'left')
            ->join('shipments', 'shipments.id_order = orders.id_order', 'left');

        if ($search !== '') {
            $insensitive = $this->orderModel->db->DBDriver === 'Postgre';
            $query->groupStart()
                ->like('orders.order_number', $search, 'both', null, $insensitive)
                ->orLike('users.name', $search, 'both', null, $insensitive)
                ->orLike('orders.recipient_name', $search, 'both', null, $insensitive)
                ->groupEnd();
        }

        if (array_key_exists($orderStatus, OrderModel::ORDER_STATUS_LABELS)) {
            $query->where('orders.order_status', $orderStatus);
        }

        if (array_key_exists($paymentStatus, OrderModel::PAYMENT_STATUS_LABELS)) {
            $query->where('payments.payment_status', $paymentStatus);
        }

        $orders = $query->orderBy('orders.id_order', 'DESC')->paginate(10, 'admin_orders');

        $data = array_merge(
            $this->baseViewData('Manajemen Pesanan — ShopEase', 'admin_orders'),
            [
                'orders'         => $orders,
                'pager'          => $this->orderModel->pager,
                'stats'          => $this->orderModel->getOrderStats(),
                'statusLabels'   => OrderModel::ORDER_STATUS_LABELS,
                'paymentLabels'  => OrderModel::PAYMENT_STATUS_LABELS,
                'shipmentLabels' => OrderModel::SHIPMENT_STATUS_LABELS,
                'filters'        => [
                    'q'              => $search,
                    'order_status'   => $orderStatus,
                    'payment_status' => $paymentStatus,
                ],
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/orders/index', $data);
    }

    /**
     * Detail pesanan beserta kontrol verifikasi pembayaran (Admin) & pengiriman (Admin/Operator).
     */
    public function show(int $id): string
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $data = array_merge(
            $this->baseViewData('Pesanan ' . $order['order_number'] . ' — ShopEase', 'admin_orders'),
            [
                'order'          => $order,
                'statusLabels'   => OrderModel::ORDER_STATUS_LABELS,
                'paymentLabels'  => OrderModel::PAYMENT_STATUS_LABELS,
                'shipmentLabels' => OrderModel::SHIPMENT_STATUS_LABELS,
                'paymentMethods' => OrderModel::PAYMENT_METHODS,
                'hideLayoutAlerts' => true,
            ]
        );

        return view('admin/orders/detail', $data);
    }

    /**
     * Admin menyetujui bukti pembayaran (BR-007, AC-11):
     * payment_status: submitted -> verified, order_status: waiting_verification -> processing.
     */
    public function verifyPayment(int $id): RedirectResponse
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null || empty($order['payment'])) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $payment = $order['payment'];
        if (
            $order['order_status'] !== OrderModel::STATUS_WAITING_VERIFICATION
            || $payment['payment_status'] !== PaymentModel::STATUS_SUBMITTED
        ) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Pembayaran tidak berada pada status Menunggu Verifikasi.');
        }

        $adminId = (int) session()->get('user_id');
        $now     = date('Y-m-d H:i:s');
        $db      = $this->orderModel->db;
        $db->transBegin();

        try {
            $this->paymentModel->update((int) $payment['id_payment'], [
                'payment_status' => PaymentModel::STATUS_VERIFIED,
                'rejection_note' => null,
                'verified_by'    => $adminId,
                'verified_at'    => $now,
            ]);

            $this->orderModel->update($id, [
                'order_status' => OrderModel::STATUS_PROCESSING,
            ]);

            $this->logModel->record(
                $id,
                $adminId,
                'admin',
                'payment',
                PaymentModel::STATUS_SUBMITTED,
                PaymentModel::STATUS_VERIFIED,
                'Pembayaran diverifikasi oleh Administrator. Pesanan diteruskan ke tahap pengemasan.'
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi verifikasi gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Gagal memverifikasi pembayaran.');
        }

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with('success', 'Pembayaran berhasil diverifikasi. Pesanan kini berstatus Diproses.');
    }

    /**
     * Admin menolak bukti pembayaran (BR-007, AC-11):
     * payment_status: submitted -> rejected, order_status -> pending_payment (customer bisa unggah ulang).
     */
    public function rejectPayment(int $id): RedirectResponse
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null || empty($order['payment'])) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $payment = $order['payment'];
        if ($payment['payment_status'] !== PaymentModel::STATUS_SUBMITTED) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Hanya bukti pembayaran berstatus Menunggu Verifikasi yang dapat ditolak.');
        }

        $note = trim((string) $this->request->getPost('rejection_note'));
        if (mb_strlen($note) < 5) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Mohon berikan alasan penolakan minimal 5 karakter.');
        }

        $adminId = (int) session()->get('user_id');
        $db      = $this->orderModel->db;
        $db->transBegin();

        try {
            $this->paymentModel->update((int) $payment['id_payment'], [
                'payment_status' => PaymentModel::STATUS_REJECTED,
                'rejection_note' => mb_substr($note, 0, 500),
                'verified_by'    => $adminId,
                'verified_at'    => date('Y-m-d H:i:s'),
            ]);

            $this->orderModel->update($id, [
                'order_status' => OrderModel::STATUS_PENDING_PAYMENT,
            ]);

            $this->logModel->record(
                $id,
                $adminId,
                'admin',
                'payment',
                PaymentModel::STATUS_SUBMITTED,
                PaymentModel::STATUS_REJECTED,
                'Bukti pembayaran ditolak: ' . mb_substr($note, 0, 300)
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penolakan gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Gagal menolak bukti pembayaran.');
        }

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with('success', 'Bukti pembayaran ditolak. Pelanggan dapat mengunggah ulang bukti yang valid.');
    }

    /**
     * Operator / Admin memperbarui status pengemasan & pengiriman + nomor resi (FR-016, AC-12).
     */
    public function updateShipment(int $id): RedirectResponse
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null || empty($order['shipment'])) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        // Hanya pesanan yang pembayarannya terverifikasi dan sedang diproses/dikirim
        if (
            ($order['payment']['payment_status'] ?? '') !== PaymentModel::STATUS_VERIFIED
            || ! in_array($order['order_status'], [OrderModel::STATUS_PROCESSING, OrderModel::STATUS_SHIPPED], true)
        ) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Pengiriman hanya dapat diperbarui setelah pembayaran diverifikasi dan pesanan berstatus Diproses/Dikirim.');
        }

        $shipmentStatus = trim((string) $this->request->getPost('shipment_status'));
        $courier        = trim((string) $this->request->getPost('courier'));
        $trackingNumber = trim((string) $this->request->getPost('tracking_number'));

        if (! in_array($shipmentStatus, [ShipmentModel::STATUS_PACKED, ShipmentModel::STATUS_SHIPPED], true)) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Status pengiriman tidak valid.');
        }

        if ($shipmentStatus === ShipmentModel::STATUS_SHIPPED && ($courier === '' || $trackingNumber === '')) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Nama kurir dan nomor resi wajib diisi saat menandai pesanan sebagai Dikirim.');
        }

        $actorId   = (int) session()->get('user_id');
        $actorRole = (string) session()->get('role');
        $now       = date('Y-m-d H:i:s');
        $db        = $this->orderModel->db;
        $db->transBegin();

        try {
            $shipmentUpdate = [
                'courier'         => $courier !== '' ? mb_substr($courier, 0, 80) : null,
                'tracking_number' => $trackingNumber !== '' ? mb_substr($trackingNumber, 0, 100) : null,
                'shipment_status' => $shipmentStatus,
                'updated_by'      => $actorId,
            ];

            if ($shipmentStatus === ShipmentModel::STATUS_SHIPPED && empty($order['shipment']['shipped_at'])) {
                $shipmentUpdate['shipped_at'] = $now;
            }

            $this->shipmentModel->update((int) $order['shipment']['id_shipment'], $shipmentUpdate);

            $nextOrderStatus = $shipmentStatus === ShipmentModel::STATUS_SHIPPED
                ? OrderModel::STATUS_SHIPPED
                : OrderModel::STATUS_PROCESSING;

            $this->orderModel->update($id, ['order_status' => $nextOrderStatus]);

            $note = $shipmentStatus === ShipmentModel::STATUS_SHIPPED
                ? 'Pesanan dikirim via ' . $courier . ' (Resi: ' . $trackingNumber . ').'
                : 'Pesanan sedang dikemas oleh tim gudang.';

            $this->logModel->record(
                $id,
                $actorId,
                $actorRole,
                'shipment',
                (string) $order['shipment']['shipment_status'],
                $shipmentStatus,
                $note
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pengiriman gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Gagal memperbarui data pengiriman.');
        }

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with('success', 'Data pengiriman berhasil diperbarui.');
    }

    /**
     * Admin / Operator menandai pesanan terkirim & selesai (`shipped` -> `completed`).
     */
    public function markCompleted(int $id): RedirectResponse
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if ($order['order_status'] !== OrderModel::STATUS_SHIPPED) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Hanya pesanan berstatus Dikirim yang dapat ditandai Selesai.');
        }

        $actorId   = (int) session()->get('user_id');
        $actorRole = (string) session()->get('role');
        $now       = date('Y-m-d H:i:s');
        $db        = $this->orderModel->db;
        $db->transBegin();

        try {
            $this->orderModel->update($id, ['order_status' => OrderModel::STATUS_COMPLETED]);

            if (! empty($order['shipment'])) {
                $this->shipmentModel->update((int) $order['shipment']['id_shipment'], [
                    'shipment_status' => ShipmentModel::STATUS_DELIVERED,
                    'delivered_at'    => $now,
                    'updated_by'      => $actorId,
                ]);
            }

            $this->logModel->record(
                $id,
                $actorId,
                $actorRole,
                'order',
                OrderModel::STATUS_SHIPPED,
                OrderModel::STATUS_COMPLETED,
                'Pesanan ditandai Selesai.'
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Gagal menandai pesanan selesai.');
        }

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with('success', 'Pesanan berhasil ditandai Selesai.');
    }

    /**
     * Admin membatalkan pesanan yang belum terverifikasi bayar (BR-011: pesanan terbayar tidak boleh dihapus).
     */
    public function cancelOrder(int $id): RedirectResponse
    {
        $order = $this->orderModel->getFullOrder($id);
        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if (($order['payment']['payment_status'] ?? '') === PaymentModel::STATUS_VERIFIED) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Pesanan yang sudah dibayar dan diverifikasi tidak dapat dibatalkan atau dihapus.');
        }

        if ($order['order_status'] === OrderModel::STATUS_CANCELLED) {
            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Pesanan sudah berstatus Dibatalkan.');
        }

        $reason  = trim((string) ($this->request->getPost('cancelled_reason') ?: 'Dibatalkan oleh Administrator.'));
        $adminId = (int) session()->get('user_id');
        $db      = $this->orderModel->db;
        $db->transBegin();

        try {
            $items = $this->orderItemModel->where('id_order', $id)->findAll();
            foreach ($items as $item) {
                if (! empty($item['id_product'])) {
                    $this->productModel->restoreStockAtomically((int) $item['id_product'], (int) $item['quantity']);
                }
            }

            $prevStatus = (string) $order['order_status'];
            $this->orderModel->update($id, [
                'order_status'     => OrderModel::STATUS_CANCELLED,
                'cancelled_reason' => mb_substr($reason, 0, 250),
            ]);

            $this->logModel->record(
                $id,
                $adminId,
                'admin',
                'order',
                $prevStatus,
                OrderModel::STATUS_CANCELLED,
                $reason
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('admin/orders/' . $id))
                ->with('error', 'Gagal membatalkan pesanan.');
        }

        return redirect()->to(site_url('admin/orders/' . $id))
            ->with('success', 'Pesanan dibatalkan dan stok produk telah dikembalikan.');
    }
}
