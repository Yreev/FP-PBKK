<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    // Status Pesanan (PRD Bagian 9.1)
    public const STATUS_PENDING_PAYMENT      = 'pending_payment';
    public const STATUS_WAITING_VERIFICATION = 'waiting_verification';
    public const STATUS_PROCESSING           = 'processing';
    public const STATUS_SHIPPED              = 'shipped';
    public const STATUS_COMPLETED            = 'completed';
    public const STATUS_CANCELLED            = 'cancelled';

    public const ORDER_STATUS_LABELS = [
        self::STATUS_PENDING_PAYMENT      => ['label' => 'Menunggu Pembayaran', 'badge' => 'text-bg-warning'],
        self::STATUS_WAITING_VERIFICATION => ['label' => 'Menunggu Verifikasi', 'badge' => 'text-bg-info'],
        self::STATUS_PROCESSING           => ['label' => 'Diproses', 'badge' => 'text-bg-primary'],
        self::STATUS_SHIPPED              => ['label' => 'Dikirim', 'badge' => 'text-bg-primary'],
        self::STATUS_COMPLETED            => ['label' => 'Selesai', 'badge' => 'text-bg-success'],
        self::STATUS_CANCELLED            => ['label' => 'Dibatalkan', 'badge' => 'text-bg-danger'],
    ];

    public const PAYMENT_STATUS_LABELS = [
        'unpaid'    => ['label' => 'Belum Dibayar', 'badge' => 'text-bg-secondary'],
        'submitted' => ['label' => 'Menunggu Verifikasi', 'badge' => 'text-bg-info'],
        'verified'  => ['label' => 'Terverifikasi', 'badge' => 'text-bg-success'],
        'rejected'  => ['label' => 'Ditolak', 'badge' => 'text-bg-danger'],
    ];

    public const SHIPMENT_STATUS_LABELS = [
        'pending'   => ['label' => 'Belum Dikirim', 'badge' => 'text-bg-secondary'],
        'packed'    => ['label' => 'Dikemas', 'badge' => 'text-bg-warning'],
        'shipped'   => ['label' => 'Dalam Pengiriman', 'badge' => 'text-bg-primary'],
        'delivered' => ['label' => 'Terkirim', 'badge' => 'text-bg-success'],
    ];

    public const SHIPPING_METHODS = [
        'reguler' => ['label' => 'Reguler (2–4 hari kerja)', 'cost' => 15000.00],
        'express' => ['label' => 'Express (1–2 hari kerja)', 'cost' => 30000.00],
    ];

    public const FREE_SHIPPING_MIN_SUBTOTAL = 500000.00;

    public const PAYMENT_METHODS = [
        'transfer_bca'     => ['label' => 'Transfer Bank BCA', 'account' => 'BCA 1234-567-890 a.n. PT ShopEase Nusantara'],
        'transfer_mandiri' => ['label' => 'Transfer Bank Mandiri', 'account' => 'Mandiri 1400-0012-3456-7 a.n. PT ShopEase Nusantara'],
        'qris_manual'      => ['label' => 'QRIS ShopEase (Verifikasi Manual)', 'account' => 'Merchant ID: ID2026SHOPEASE01 · PT ShopEase Nusantara'],
    ];

    protected $table         = 'orders';
    protected $primaryKey    = 'id_order';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id_user',
        'id_address',
        'order_number',
        'recipient_name',
        'recipient_phone',
        'shipping_address',
        'shipping_city',
        'shipping_province',
        'shipping_postal_code',
        'shipping_method',
        'subtotal',
        'shipping_cost',
        'total',
        'order_status',
        'notes',
        'cancelled_reason',
    ];
    protected $useTimestamps = true;

    public static function calculateShippingCost(string $method, float $subtotal): float
    {
        if ($method === 'reguler' && $subtotal >= self::FREE_SHIPPING_MIN_SUBTOTAL) {
            return 0.00;
        }

        return (float) (self::SHIPPING_METHODS[$method]['cost'] ?? 15000.00);
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = 'SE-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->where('order_number', $number)->countAllResults() > 0);

        return $number;
    }

    /**
     * Ambil ringkasan statistik pesanan & omzet untuk Dashboard Admin/Operator (FR-018).
     *
     * @return array{
     *     total_orders: int,
     *     pending_payment: int,
     *     waiting_verification: int,
     *     processing: int,
     *     shipped: int,
     *     completed: int,
     *     cancelled: int,
     *     verified_revenue: float
     * }
     */
    public function getOrderStats(): array
    {
        $builder = $this->db->table($this->table);

        $revenueRow = $this->db->table('orders')
            ->selectSum('orders.total', 'revenue')
            ->join('payments', 'payments.id_order = orders.id_order')
            ->where('payments.payment_status', 'verified')
            ->where('orders.order_status !=', self::STATUS_CANCELLED)
            ->get()
            ->getRowArray();

        return [
            'total_orders'         => (int) $builder->countAllResults(true),
            'pending_payment'      => (int) $builder->where('order_status', self::STATUS_PENDING_PAYMENT)->countAllResults(true),
            'waiting_verification' => (int) $builder->where('order_status', self::STATUS_WAITING_VERIFICATION)->countAllResults(true),
            'processing'           => (int) $builder->where('order_status', self::STATUS_PROCESSING)->countAllResults(true),
            'shipped'              => (int) $builder->where('order_status', self::STATUS_SHIPPED)->countAllResults(true),
            'completed'            => (int) $builder->where('order_status', self::STATUS_COMPLETED)->countAllResults(true),
            'cancelled'            => (int) $builder->where('order_status', self::STATUS_CANCELLED)->countAllResults(true),
            'verified_revenue'     => (float) ($revenueRow['revenue'] ?? 0),
        ];
    }

    /**
     * Ambil detail lengkap satu pesanan beserta payment, shipment, items, logs, dan data customer.
     *
     * @return array<string, mixed>|null
     */
    public function getFullOrder(int $orderId): ?array
    {
        $order = $this->select('orders.*, users.name AS customer_name, users.email AS customer_email, users.phone AS customer_phone')
            ->join('users', 'users.id_user = orders.id_user')
            ->where('orders.id_order', $orderId)
            ->first();

        if ($order === null) {
            return null;
        }

        $itemModel     = new OrderItemModel($this->db);
        $paymentModel  = new PaymentModel($this->db);
        $shipmentModel = new ShipmentModel($this->db);
        $logModel      = new OrderStatusLogModel($this->db);

        $order['items']    = $itemModel->where('id_order', $orderId)->orderBy('id_order_item', 'ASC')->findAll();
        $order['payment']  = $paymentModel->where('id_order', $orderId)->first();
        $order['shipment'] = $shipmentModel->where('id_order', $orderId)->first();
        $order['logs']     = $logModel->getByOrder($orderId);

        return $order;
    }

    /**
     * Ambil pesanan milik customer tertentu berdasarkan order_number (BR-006 / AC-10).
     *
     * @return array<string, mixed>|null
     */
    public function findByNumberForUser(string $orderNumber, int $userId): ?array
    {
        $row = $this->where('order_number', $orderNumber)
            ->where('id_user', $userId)
            ->first();

        if ($row === null) {
            return null;
        }

        return $this->getFullOrder((int) $row['id_order']);
    }
}
