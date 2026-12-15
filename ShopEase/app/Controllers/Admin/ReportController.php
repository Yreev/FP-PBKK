<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

class ReportController extends BaseController
{
    private OrderModel $orderModel;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
    }

    /**
     * Laporan rekap penjualan berdasarkan periode dan status.
     */
    public function index(): string
    {
        $report = $this->buildReportPayload();

        $data = array_merge(
            $this->baseViewData('Laporan Penjualan — ShopEase', 'admin_reports'),
            $report
        );

        return view('admin/reports/index', $data);
    }

    /**
     * Generate Laporan Transaksi Penjualan dalam format PDF menggunakan Dompdf.
     */
    public function exportPdf(): ResponseInterface
    {
        $report = $this->buildReportPayload();
        $report['generatedAt'] = date('d M Y, H:i') . ' WIB';

        $html = view('admin/reports/pdf', $report);

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsHtml5ParserEnabled(true);
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'laporan-penjualan-shopease-' . date('Ymd-His') . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) $dompdf->output());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportPayload(): array
    {
        [$startDate, $endDate, $status] = $this->parseFilters();
        $rows                           = $this->fetchReportOrders($startDate, $endDate, $status);

        $totalOrders     = count($rows);
        $verifiedRevenue = 0.0;
        $verifiedCount   = 0;
        $statusBreakdown = [];

        foreach (OrderModel::ORDER_STATUS_LABELS as $code => $meta) {
            $statusBreakdown[$code] = ['label' => $meta['label'], 'badge' => $meta['badge'], 'count' => 0, 'sum' => 0.0];
        }

        foreach ($rows as $row) {
            $st = (string) $row['order_status'];
            if (isset($statusBreakdown[$st])) {
                $statusBreakdown[$st]['count']++;
                $statusBreakdown[$st]['sum'] += (float) $row['total'];
            }
            if (($row['payment_status'] ?? '') === PaymentModel::STATUS_VERIFIED && $st !== OrderModel::STATUS_CANCELLED) {
                $verifiedRevenue += (float) $row['total'];
                $verifiedCount++;
            }
        }

        $avgOrderValue = $verifiedCount > 0 ? round($verifiedRevenue / $verifiedCount, 2) : 0.0;

        $topBuilder = $this->orderModel->db->table('order_items')
            ->select('order_items.product_name, SUM(order_items.quantity) AS total_qty, SUM(order_items.subtotal) AS total_sales')
            ->join('orders', 'orders.id_order = order_items.id_order')
            ->where('orders.order_status !=', OrderModel::STATUS_CANCELLED);

        if ($startDate !== '') {
            $topBuilder->where('orders.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $topBuilder->where('orders.created_at <=', $endDate . ' 23:59:59');
        }

        $topProducts = $topBuilder
            ->groupBy('order_items.product_name')
            ->orderBy('total_qty', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return [
            'orders'          => $rows,
            'totalOrders'     => $totalOrders,
            'verifiedCount'   => $verifiedCount,
            'verifiedRevenue' => $verifiedRevenue,
            'avgOrderValue'   => $avgOrderValue,
            'statusBreakdown' => $statusBreakdown,
            'topProducts'     => $topProducts,
            'statusLabels'    => OrderModel::ORDER_STATUS_LABELS,
            'paymentLabels'   => OrderModel::PAYMENT_STATUS_LABELS,
            'filters'         => [
                'start_date' => $startDate,
                'end_date'   => $endDate,
                'status'     => $status,
            ],
        ];
    }

    /**
     * Ekspor laporan penjualan ke CSV dengan sanitasi anti CSV Formula Injection.
     */
    public function exportCsv(): ResponseInterface
    {
        [$startDate, $endDate, $status] = $this->parseFilters();
        $rows                           = $this->fetchReportOrders($startDate, $endDate, $status);

        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, [
            'No Pesanan',
            'Tanggal',
            'Pelanggan',
            'Email',
            'Subtotal (IDR)',
            'Ongkir (IDR)',
            'Total (IDR)',
            'Status Pesanan',
            'Status Pembayaran',
            'Kurir',
            'No Resi',
        ]);

        foreach ($rows as $row) {
            fputcsv($stream, [
                $this->csvSafe((string) $row['order_number']),
                $this->csvSafe((string) ($row['created_at'] ?? '')),
                $this->csvSafe((string) ($row['customer_name'] ?? '')),
                $this->csvSafe((string) ($row['customer_email'] ?? '')),
                (string) $row['subtotal'],
                (string) $row['shipping_cost'],
                (string) $row['total'],
                $this->csvSafe((string) $row['order_status']),
                $this->csvSafe((string) ($row['payment_status'] ?? 'unpaid')),
                $this->csvSafe((string) ($row['courier'] ?? '-')),
                $this->csvSafe((string) ($row['tracking_number'] ?? '-')),
            ]);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        $filename = 'laporan-penjualan-shopease-' . date('Ymd-His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody("\xEF\xBB\xBF" . $csv);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseFilters(): array
    {
        $startDate = trim((string) $this->request->getGet('start_date'));
        $endDate   = trim((string) $this->request->getGet('end_date'));
        $status    = trim((string) $this->request->getGet('status'));

        if ($startDate !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
            $startDate = '';
        }
        if ($endDate !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
            $endDate = '';
        }
        if (! array_key_exists($status, OrderModel::ORDER_STATUS_LABELS)) {
            $status = '';
        }

        return [$startDate, $endDate, $status];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchReportOrders(string $startDate, string $endDate, string $status): array
    {
        $query = $this->orderModel
            ->select('orders.*, users.name AS customer_name, users.email AS customer_email, payments.payment_status, shipments.courier, shipments.tracking_number')
            ->join('users', 'users.id_user = orders.id_user')
            ->join('payments', 'payments.id_order = orders.id_order', 'left')
            ->join('shipments', 'shipments.id_order = orders.id_order', 'left');

        if ($startDate !== '') {
            $query->where('orders.created_at >=', $startDate . ' 00:00:00');
        }
        if ($endDate !== '') {
            $query->where('orders.created_at <=', $endDate . ' 23:59:59');
        }
        if ($status !== '') {
            $query->where('orders.order_status', $status);
        }

        return $query->orderBy('orders.id_order', 'DESC')->findAll();
    }

    /**
     * Mencegah serangan CSV Formula Injection saat file dibuka di Excel/Sheets.
     */
    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
