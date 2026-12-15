<?php

use App\Models\ProductModel;

$filters       = $filters ?? ['start_date' => '', 'end_date' => '', 'status' => ''];
$periodLabel   = 'Semua Periode';
if ($filters['start_date'] !== '' && $filters['end_date'] !== '') {
    $periodLabel = $filters['start_date'] . ' s.d. ' . $filters['end_date'];
} elseif ($filters['start_date'] !== '') {
    $periodLabel = 'Mulai ' . $filters['start_date'];
} elseif ($filters['end_date'] !== '') {
    $periodLabel = 'Sampai ' . $filters['end_date'];
}

$statusFilterLabel = $filters['status'] !== ''
    ? ($statusLabels[$filters['status']]['label'] ?? $filters['status'])
    : 'Semua Status';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi Penjualan — ShopEase</title>
    <style>
        @page { margin: 22mm 16mm; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10px;
            color: #222222;
            line-height: 1.45;
        }
        .header {
            border-bottom: 2px solid #222222;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #222222;
        }
        .brand span {
            color: #717fe0;
        }
        .report-title {
            font-size: 14px;
            font-weight: bold;
            margin-top: 4px;
            text-transform: uppercase;
        }
        .meta {
            font-size: 9px;
            color: #555555;
            margin-top: 4px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 16px -6px;
        }
        .kpi-cell {
            width: 25%;
            background: #f6f7fc;
            border: 1px solid #d9ddf5;
            padding: 8px 10px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #555555;
            margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 12px;
            font-weight: bold;
            color: #222222;
        }
        .kpi-value.accent {
            color: #198754;
        }
        h2 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 14px 0 6px 0;
            color: #222222;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data th {
            background: #222222;
            color: #ffffff;
            text-align: left;
            padding: 6px 7px;
            font-size: 9px;
            font-weight: bold;
            border: 1px solid #222222;
        }
        table.data td {
            padding: 6px 7px;
            border: 1px solid #dddddd;
            font-size: 9px;
            vertical-align: top;
        }
        table.data tr:nth-child(even) td {
            background: #fafafa;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .total-row td {
            background: #eef0fd !important;
            font-weight: bold;
            border-top: 2px solid #717fe0;
            font-size: 10px;
        }
        .footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #dddddd;
            font-size: 8px;
            color: #666666;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SHOP<span>EASE</span></div>
        <div class="report-title">Laporan Transaksi Penjualan</div>
        <div class="meta">
            Periode: <strong><?= esc($periodLabel) ?></strong> &nbsp;|&nbsp;
            Status: <strong><?= esc($statusFilterLabel) ?></strong> &nbsp;|&nbsp;
            Dicetak: <?= esc($generatedAt ?? date('d M Y, H:i')) ?>
        </div>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Omzet Terverifikasi</div>
                <div class="kpi-value accent"><?= esc(ProductModel::formatRupiah($verifiedRevenue)) ?></div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Pesanan</div>
                <div class="kpi-value"><?= esc($totalOrders) ?> Pesanan</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Pesanan Terverifikasi</div>
                <div class="kpi-value"><?= esc($verifiedCount) ?> Pesanan</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Rata-rata Transaksi</div>
                <div class="kpi-value"><?= esc(ProductModel::formatRupiah($avgOrderValue)) ?></div>
            </td>
        </tr>
    </table>

    <h2>Rincian Transaksi Penjualan</h2>
    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th style="width: 15%;">Tanggal</th>
                <th style="width: 19%;">No. Pesanan</th>
                <th style="width: 21%;">Pelanggan</th>
                <th style="width: 13%;">Status</th>
                <th style="width: 12%;">Pembayaran</th>
                <th class="text-right" style="width: 15%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($orders)): ?>
                <tr>
                    <td colspan="7" class="text-center">Belum ada transaksi pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($orders as $i => $ord): ?>
                    <?php
                    $oLabel = $statusLabels[$ord['order_status']]['label'] ?? $ord['order_status'];
                    $pCode  = (string) ($ord['payment_status'] ?? 'unpaid');
                    $pLabel = $paymentLabels[$pCode]['label'] ?? $pCode;
                    ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><?= esc(substr((string) ($ord['created_at'] ?? '-'), 0, 10)) ?></td>
                        <td><?= esc($ord['order_number']) ?></td>
                        <td><?= esc($ord['customer_name']) ?></td>
                        <td><?= esc($oLabel) ?></td>
                        <td><?= esc($pLabel) ?></td>
                        <td class="text-right"><?= esc(ProductModel::formatRupiah($ord['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            <tr class="total-row">
                <td colspan="6" class="text-right">Total Omzet Terverifikasi</td>
                <td class="text-right"><?= esc(ProductModel::formatRupiah($verifiedRevenue)) ?></td>
            </tr>
        </tbody>
    </table>

    <h2>Produk Terlaris (Pesanan Aktif)</h2>
    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 7%;">No</th>
                <th style="width: 58%;">Nama Produk</th>
                <th class="text-center" style="width: 15%;">Unit Terjual</th>
                <th class="text-right" style="width: 20%;">Total Penjualan</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($topProducts)): ?>
                <tr>
                    <td colspan="4" class="text-center">Belum ada penjualan produk pada periode ini.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($topProducts as $idx => $tp): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td><?= esc($tp['product_name']) ?></td>
                        <td class="text-center"><?= esc($tp['total_qty']) ?></td>
                        <td class="text-right"><?= esc(ProductModel::formatRupiah($tp['total_sales'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan otomatis oleh sistem ShopEase (CodeIgniter 4 + Dompdf).
    </div>
</body>
</html>
