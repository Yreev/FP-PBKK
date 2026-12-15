<?php

use App\Models\ProductModel;

$filters = $filters ?? ['q' => '', 'order_status' => '', 'payment_status' => ''];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle mb-2">
                    Order Management · <?= esc(strtoupper($currentUser['role'] ?? 'STAFF')) ?>
                </span>
                <h1 class="h3 fw-bold mb-1">Manajemen Pesanan &amp; Pengiriman</h1>
                <p class="text-muted small mb-0">Verifikasi pembayaran manual (Admin) dan kelola pengemasan/pengiriman resi (Admin &amp; Operator).</p>
            </div>
            <div class="d-flex gap-2">
                <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                    <a href="<?= site_url('admin/reports') ?>" class="btn btn-se-outline btn-sm">Laporan Penjualan</a>
                <?php endif; ?>
                <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary btn-sm">Kelola Produk</a>
            </div>
        </div>

        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <!-- Ringkasan Order -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Total Pesanan</div>
                        <div class="h4 fw-bold mb-0"><?= esc($stats['total_orders']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Menunggu Bayar</div>
                        <div class="h4 fw-bold text-warning mb-0"><?= esc($stats['pending_payment']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Perlu Verifikasi</div>
                        <div class="h4 fw-bold text-info mb-0"><?= esc($stats['waiting_verification']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Diproses</div>
                        <div class="h4 fw-bold text-primary mb-0"><?= esc($stats['processing']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Dikirim / Selesai</div>
                        <div class="h4 fw-bold text-success mb-0"><?= esc($stats['shipped'] + $stats['completed']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 shadow-sm h-100">
                    <div class="card-body py-3">
                        <div class="small text-muted">Omzet Terverifikasi</div>
                        <div class="h6 fw-bold text-success mb-0 mt-1"><?= esc(ProductModel::formatRupiah($stats['verified_revenue'])) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="<?= site_url('admin/orders') ?>" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label for="ord-q" class="form-label small text-muted mb-1">Cari No. Order / Pelanggan</label>
                        <input id="ord-q" type="search" name="q" value="<?= esc($filters['q']) ?>" class="form-control form-control-sm" placeholder="SE-2026... atau nama">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ord-st" class="form-label small text-muted mb-1">Status Pesanan</label>
                        <select id="ord-st" name="order_status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <?php foreach ($statusLabels as $code => $meta): ?>
                                <option value="<?= esc($code) ?>" <?= $filters['order_status'] === $code ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="pay-st" class="form-label small text-muted mb-1">Pembayaran</label>
                        <select id="pay-st" name="payment_status" class="form-select form-select-sm">
                            <option value="">Semua</option>
                            <?php foreach ($paymentLabels as $code => $meta): ?>
                                <option value="<?= esc($code) ?>" <?= $filters['payment_status'] === $code ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary btn-sm flex-grow-1">Filter</button>
                        <a href="<?= site_url('admin/orders') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Pesanan -->
        <div class="card border rounded-4 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                            <th>Pembayaran</th>
                            <th>Pengiriman</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $ord): ?>
                            <?php
                            $oMeta = $statusLabels[$ord['order_status']] ?? ['label' => $ord['order_status'], 'badge' => 'text-bg-secondary'];
                            $pCode = (string) ($ord['payment_status'] ?? 'unpaid');
                            $pMeta = $paymentLabels[$pCode] ?? ['label' => $pCode, 'badge' => 'text-bg-secondary'];
                            $sCode = (string) ($ord['shipment_status'] ?? 'pending');
                            $sMeta = $shipmentLabels[$sCode] ?? ['label' => $sCode, 'badge' => 'text-bg-secondary'];
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><code><?= esc($ord['order_number']) ?></code></div>
                                    <div class="small text-muted"><?= esc($ord['created_at'] ?: '-') ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold small"><?= esc($ord['customer_name']) ?></div>
                                    <div class="small text-muted"><?= esc($ord['customer_email']) ?></div>
                                </td>
                                <td class="fw-semibold text-success text-nowrap"><?= esc(ProductModel::formatRupiah($ord['total'])) ?></td>
                                <td><span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span></td>
                                <td><span class="badge <?= esc($pMeta['badge']) ?>"><?= esc($pMeta['label']) ?></span></td>
                                <td class="small">
                                    <span class="badge <?= esc($sMeta['badge']) ?>"><?= esc($sMeta['label']) ?></span>
                                    <?php if (! empty($ord['tracking_number'])): ?>
                                        <div class="text-muted mt-1"><?= esc($ord['courier']) ?> · <?= esc($ord['tracking_number']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= site_url('admin/orders/' . $ord['id_order']) ?>" class="btn btn-se-primary btn-sm">Kelola</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada data pesanan yang cocok.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (isset($pager) && $pager->getPageCount('admin_orders') > 1): ?>
                <div class="card-footer bg-white py-3 d-flex justify-content-end">
                    <?= $pager->links('admin_orders', 'bootstrap_full') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
