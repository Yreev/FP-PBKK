<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusLogModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;
use App\Models\ShipmentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class OrderController extends BaseController
{
    private const MAX_PROOF_SIZE_MB = 2;
    private const ALLOWED_MIMES     = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    private const ALLOWED_EXTS      = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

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
     * Riwayat pesanan milik customer yang sedang login (FR-017, BR-006, AC-10).
     */
    public function index(): string
    {
        $userId = (int) session()->get('user_id');
        $status = trim((string) $this->request->getGet('status'));

        $query = $this->orderModel
            ->select('orders.*, payments.payment_status, payments.method AS payment_method, shipments.shipment_status, shipments.courier, shipments.tracking_number')
            ->join('payments', 'payments.id_order = orders.id_order', 'left')
            ->join('shipments', 'shipments.id_order = orders.id_order', 'left')
            ->where('orders.id_user', $userId);

        if (array_key_exists($status, OrderModel::ORDER_STATUS_LABELS)) {
            $query->where('orders.order_status', $status);
        }

        $orders = $query->orderBy('orders.id_order', 'DESC')->paginate(8, 'orders');

        $data = array_merge(
            $this->baseViewData('Pesanan Saya — ShopEase', 'pesanan'),
            [
                'orders'         => $orders,
                'pager'          => $this->orderModel->pager,
                'selectedStatus' => $status,
                'statusLabels'   => OrderModel::ORDER_STATUS_LABELS,
                'paymentLabels'  => OrderModel::PAYMENT_STATUS_LABELS,
            ]
        );

        return view('orders/index', $data);
    }

    /**
     * Detail satu pesanan milik customer (BR-006 / AC-10: IDOR-protected).
     */
    public function show(string $orderNumber): string
    {
        $userId = (int) session()->get('user_id');
        $order  = $this->orderModel->findByNumberForUser($orderNumber, $userId);

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $data = array_merge(
            $this->baseViewData('Detail Pesanan ' . $order['order_number'] . ' — ShopEase', 'pesanan'),
            [
                'order'          => $order,
                'statusLabels'   => OrderModel::ORDER_STATUS_LABELS,
                'paymentLabels'  => OrderModel::PAYMENT_STATUS_LABELS,
                'shipmentLabels' => OrderModel::SHIPMENT_STATUS_LABELS,
                'paymentMethods' => OrderModel::PAYMENT_METHODS,
                'hideLayoutAlerts' => true,
            ]
        );

        return view('orders/detail', $data);
    }

    /**
     * Unggah bukti pembayaran manual ke penyimpanan privat `writable/uploads/payments/` (FR-014).
     */
    public function uploadPaymentProof(string $orderNumber): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $order  = $this->orderModel->findByNumberForUser($orderNumber, $userId);

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $payment = $order['payment'] ?? null;
        if ($payment === null) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Data pembayaran tidak ditemukan.');
        }

        // Validasi state machine: hanya boleh unggah saat pending_payment & (unpaid atau rejected)
        if (
            $order['order_status'] !== OrderModel::STATUS_PENDING_PAYMENT
            || ! in_array($payment['payment_status'], [PaymentModel::STATUS_UNPAID, PaymentModel::STATUS_REJECTED], true)
        ) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Bukti pembayaran tidak dapat diunggah untuk status pesanan saat ini.');
        }

        $file = $this->request->getFile('proof_file');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Pilih file bukti pembayaran yang valid (JPG, PNG, WEBP, atau PDF, maks. 2 MB).');
        }

        $mime = (string) $file->getMimeType();
        $ext  = strtolower((string) $file->getExtension());

        if (! in_array($mime, self::ALLOWED_MIMES, true) || ! in_array($ext, self::ALLOWED_EXTS, true)) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Format file tidak diizinkan. Gunakan JPG, PNG, WEBP, atau PDF.');
        }

        if ($file->getSizeByUnit('mb') > self::MAX_PROOF_SIZE_MB) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Ukuran file melebihi batas maksimal 2 MB.');
        }

        // Validasi magic-bytes konten file untuk mencegah polyglot/file palsu
        $tmpPath = $file->getTempName();
        if ($mime === 'application/pdf') {
            $header = @file_get_contents($tmpPath, false, null, 0, 5);
            if ($header !== '%PDF-') {
                return redirect()->to(site_url('pesanan/' . $orderNumber))
                    ->with('error', 'Konten file PDF tidak valid.');
            }
        } elseif (@getimagesize($tmpPath) === false) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Konten file gambar tidak valid atau rusak.');
        }

        $directory = $this->privateProofDirectory();
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Direktori penyimpanan bukti pembayaran tidak tersedia.');
        }

        $filename = $file->getRandomName();
        $file->move($directory, $filename);

        $oldProof = (string) ($payment['proof_file'] ?? '');
        $db       = $this->orderModel->db;
        $db->transBegin();

        try {
            $this->paymentModel->update((int) $payment['id_payment'], [
                'proof_file'     => $filename,
                'payment_status' => PaymentModel::STATUS_SUBMITTED,
                'rejection_note' => null,
            ]);

            $this->orderModel->update((int) $order['id_order'], [
                'order_status' => OrderModel::STATUS_WAITING_VERIFICATION,
            ]);

            $this->logModel->record(
                (int) $order['id_order'],
                $userId,
                'customer',
                'payment',
                (string) $payment['payment_status'],
                PaymentModel::STATUS_SUBMITTED,
                'Customer mengunggah bukti pembayaran.'
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi database gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();
            if (is_file($directory . $filename)) {
                @unlink($directory . $filename);
            }

            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Terjadi kesalahan saat menyimpan bukti pembayaran.');
        }

        // Hapus bukti lama jika customer mengunggah ulang setelah ditolak
        if ($oldProof !== '' && is_file($directory . basename($oldProof))) {
            @unlink($directory . basename($oldProof));
        }

        return redirect()->to(site_url('pesanan/' . $orderNumber))
            ->with('success', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi Administrator.');
    }

    /**
     * Endpoint privat terotorisasi untuk melihat bukti pembayaran (Owner / Admin / Operator).
     * Mencegah IDOR & path traversal.
     */
    public function viewPaymentProof(string $orderNumber): ResponseInterface
    {
        $userId = (int) session()->get('user_id');
        $role   = (string) session()->get('role');

        $order = $this->orderModel->where('order_number', $orderNumber)->first();
        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Bukti pembayaran tidak ditemukan.');
        }

        // Otorisasi ketat: hanya pemilik pesanan atau admin/operator
        if (! in_array($role, ['admin', 'operator'], true) && (int) $order['id_user'] !== $userId) {
            return $this->response->setStatusCode(403)->setBody('Akses ditolak.');
        }

        $payment = $this->paymentModel->where('id_order', (int) $order['id_order'])->first();
        if ($payment === null || empty($payment['proof_file'])) {
            throw PageNotFoundException::forPageNotFound('Bukti pembayaran belum diunggah.');
        }

        $safeName = basename((string) $payment['proof_file']);
        $fullPath = $this->privateProofDirectory() . $safeName;
        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('Berkas bukti pembayaran tidak ditemukan.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) ($finfo->file($fullPath) ?: 'application/octet-stream');

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($fullPath));
    }

    /**
     * Batalkan pesanan oleh customer saat masih `pending_payment` dan kembalikan stok secara transaksional.
     */
    public function cancel(string $orderNumber): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $order  = $this->orderModel->findByNumberForUser($orderNumber, $userId);

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if ($order['order_status'] !== OrderModel::STATUS_PENDING_PAYMENT) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Pesanan hanya dapat dibatalkan saat masih menunggu pembayaran.');
        }

        $reason = trim((string) ($this->request->getPost('reason') ?: 'Dibatalkan oleh pelanggan.'));
        $db     = $this->orderModel->db;
        $db->transBegin();

        try {
            $items = $this->orderItemModel->where('id_order', (int) $order['id_order'])->findAll();
            foreach ($items as $item) {
                if (! empty($item['id_product'])) {
                    $this->productModel->restoreStockAtomically((int) $item['id_product'], (int) $item['quantity']);
                }
            }

            $this->orderModel->update((int) $order['id_order'], [
                'order_status'     => OrderModel::STATUS_CANCELLED,
                'cancelled_reason' => mb_substr($reason, 0, 250),
            ]);

            $this->logModel->record(
                (int) $order['id_order'],
                $userId,
                'customer',
                'order',
                OrderModel::STATUS_PENDING_PAYMENT,
                OrderModel::STATUS_CANCELLED,
                $reason
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pembatalan gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Gagal membatalkan pesanan.');
        }

        return redirect()->to(site_url('pesanan/' . $orderNumber))
            ->with('success', 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.');
    }

    /**
     * Customer mengonfirmasi pesanan telah diterima (`shipped` -> `completed`).
     */
    public function confirmComplete(string $orderNumber): RedirectResponse
    {
        $userId = (int) session()->get('user_id');
        $order  = $this->orderModel->findByNumberForUser($orderNumber, $userId);

        if ($order === null) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        if ($order['order_status'] !== OrderModel::STATUS_SHIPPED) {
            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Pesanan hanya dapat diselesaikan setelah berstatus Dikirim.');
        }

        $now = date('Y-m-d H:i:s');
        $db  = $this->orderModel->db;
        $db->transBegin();

        try {
            $this->orderModel->update((int) $order['id_order'], [
                'order_status' => OrderModel::STATUS_COMPLETED,
            ]);

            if (! empty($order['shipment'])) {
                $this->shipmentModel->update((int) $order['shipment']['id_shipment'], [
                    'shipment_status' => ShipmentModel::STATUS_DELIVERED,
                    'delivered_at'    => $now,
                    'updated_by'      => $userId,
                ]);
            }

            $this->logModel->record(
                (int) $order['id_order'],
                $userId,
                'customer',
                'order',
                OrderModel::STATUS_SHIPPED,
                OrderModel::STATUS_COMPLETED,
                'Customer mengonfirmasi pesanan telah diterima.'
            );

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi gagal.');
            }

            $db->transCommit();
        } catch (\Throwable) {
            $db->transRollback();

            return redirect()->to(site_url('pesanan/' . $orderNumber))
                ->with('error', 'Gagal menyelesaikan pesanan.');
        }

        return redirect()->to(site_url('pesanan/' . $orderNumber))
            ->with('success', 'Terima kasih! Pesanan telah ditandai sebagai Selesai.');
    }

    private function privateProofDirectory(): string
    {
        return rtrim(WRITEPATH, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'payments' . DIRECTORY_SEPARATOR;
    }
}
