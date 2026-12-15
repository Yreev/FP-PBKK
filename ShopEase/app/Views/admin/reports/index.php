<?php

use App\Models\ProductModel;

$filters = $filters ?? ['start_date' => '', 'end_date' => '', 'status' => ''];
$queryStr = http_build_query(array_filter($filters, static fn ($v): bool => $v !== ''));
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-success-subtle text-success border border-success-subtle mb-2">Laporan Penjualan</span>
                <h1 class="h3 fw-bold mb-1">Laporan Penjualan ShopEase</h1>
                <p class="text-muted small mb-0">Rekap transaksi, omzet terverifikasi, produk terlaris, serta ekspor laporan PDF &amp; CSV.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/reports/pdf' . ($queryStr !== '' ? '?' . $queryStr : '')) ?>" class="btn btn-danger btn-sm rounded-pill px-3">
                    Unduh PDF
                </a>
                <a href="<?= site_url('admin/reports/export' . ($queryStr !== '' ? '?' . $queryStr : '')) ?>" class="btn btn-se-primary btn-sm">
                    Unduh CSV
                </a>
                <a href="<?= site_url('admin') ?>" class="btn btn-outline-secondary btn-sm">&larr; Dashboard Admin</a>
            </div>
        </div>

        <!-- Filter Periode -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="<?= site_url('admin/reports') ?>" class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label for="rep-start" class="form-label small text-muted mb-1">Tanggal Mulai</label>
                        <input id="rep-start" type="date" name="start_date" value="<?= esc($filters['start_date']) ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="rep-end" class="form-label small text-muted mb-1">Tanggal Akhir</label>
                        <input id="rep-end" type="date" name="end_date" value="<?= esc($filters['end_date']) ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3">
                        <label for="rep-status" class="form-label small text-muted mb-1">Status Pesanan</label>
                        <select id="rep-status" name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <?php foreach ($statusLabels as $code => $meta): ?>
                                <option value="<?= esc($code) ?>" <?= $filters['status'] === $code ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary btn-sm flex-grow-1">Terapkan</button>
                        <a href="<?= site_url('admin/reports') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- KPI Ringkasan -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Omzet Terverifikasi</div>
                        <div class="h4 fw-bold text-success mb-0"><?= esc(ProductModel::formatRupiah($verifiedRevenue)) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Total Pesanan</div>
                        <div class="h4 fw-bold mb-0"><?= esc($totalOrders) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Pesanan Terverifikasi Bayar</div>
                        <div class="h4 fw-bold text-primary mb-0"><?= esc($verifiedCount) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Rata-rata Nilai Pesanan</div>
                        <div class="h4 fw-bold mb-0"><?= esc(ProductModel::formatRupiah($avgOrderValue)) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Breakdown Status -->
            <div class="col-lg-6">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Rekap per Status Pesanan</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Status</th>
                                    <th class="text-center">Jumlah</th>
                                    <th class="text-end">Total Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($statusBreakdown as $item): ?>
                                    <tr>
                                        <td><span class="badge <?= esc($item['badge']) ?>"><?= esc($item['label']) ?></span></td>
                                        <td class="text-center fw-semibold"><?= esc($item['count']) ?></td>
                                        <td class="text-end"><?= esc(ProductModel::formatRupiah($item['sum'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Produk Terlaris -->
            <div class="col-lg-6">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Produk Terlaris (Pesanan Aktif)</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Unit Terjual</th>
                                    <th class="text-end">Total Penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topProducts as $tp): ?>
                                    <tr>
                                        <td class="fw-semibold small"><?= esc($tp['product_name']) ?></td>
                                        <td class="text-center"><?= esc($tp['total_qty']) ?></td>
                                        <td class="text-end text-success fw-semibold"><?= esc(ProductModel::formatRupiah($tp['total_sales'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($topProducts)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-3 text-muted small">Belum ada transaksi produk pada periode ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Detail Transaksi -->
        <div class="card border rounded-4 shadow-sm overflow-hidden">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Rincian Transaksi (<?= esc(count($orders)) ?>)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Pembayaran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <?php
                            $oMeta = $statusLabels[$ord['order_status']] ?? ['label' => $ord['order_status'], 'badge' => 'text-bg-secondary'];
                            $pCode = (string) ($ord['payment_status'] ?? 'unpaid');
                            $pMeta = $paymentLabels[$pCode] ?? ['label' => $pCode, 'badge' => 'text-bg-secondary'];
                            ?>
                            <tr>
                                <td><a href="<?= site_url('admin/orders/' . $ord['id_order']) ?>" class="fw-semibold text-decoration-none"><code><?= esc($ord['order_number']) ?></code></a></td>
                                <td class="small text-muted"><?= esc($ord['created_at'] ?: '-') ?></td>
                                <td class="small"><?= esc($ord['customer_name']) ?></td>
                                <td class="fw-semibold text-success"><?= esc(ProductModel::formatRupiah($ord['total'])) ?></td>
                                <td><span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span></td>
                                <td><span class="badge <?= esc($pMeta['badge']) ?>"><?= esc($pMeta['label']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada transaksi pada periode ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
