<?php

use App\Models\ProductModel;

$productStats = $productStats ?? ['total_products' => 0, 'available_products' => 0, 'unavailable_products' => 0, 'low_stock_products' => 0, 'out_of_stock_products' => 0];
$orderStats   = $orderStats ?? ['total_orders' => 0, 'waiting_verification' => 0, 'processing' => 0, 'completed' => 0, 'verified_revenue' => 0];
$recentOrders = $recentOrders ?? [];
$inventoryAlerts = $inventoryAlerts ?? [];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-success-subtle text-success border border-success-subtle mb-2">Role: Administrator</span>
                <h1 class="h2 fw-bold mb-1">Dashboard Admin ShopEase</h1>
                <p class="text-muted mb-0">
                    Selamat datang, <strong><?= esc($currentUser['name'] ?? 'Admin') ?></strong> (<?= esc($currentUser['email'] ?? '') ?>).
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/orders') ?>" class="btn btn-se-primary">Kelola Pesanan</a>
                <a href="<?= site_url('admin/products') ?>" class="btn btn-se-outline">Kelola Produk</a>
                <a href="<?= site_url('admin/categories') ?>" class="btn btn-outline-secondary">Kategori</a>
                <a href="<?= site_url('admin/reports') ?>" class="btn btn-outline-success">Laporan</a>
            </div>
        </div>

        <!-- Ringkasan Penjualan, Pesanan & Produk (FR-018) -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Omzet Terverifikasi</div>
                        <div class="h4 fw-bold text-success mb-0"><?= esc(ProductModel::formatRupiah($orderStats['verified_revenue'])) ?></div>
                        <div class="small text-muted mt-1">Total Pesanan: <?= esc($orderStats['total_orders']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Menunggu Verifikasi Bayar</div>
                        <div class="h3 fw-bold text-info mb-0"><?= esc($orderStats['waiting_verification']) ?></div>
                        <div class="small text-muted mt-1">Diproses: <?= esc($orderStats['processing']) ?> · Selesai: <?= esc($orderStats['completed']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Total Produk / Kategori</div>
                        <div class="h3 fw-bold mb-0"><?= esc($productStats['total_products']) ?> <span class="text-muted fs-5">/ <?= esc($totalCategories) ?></span></div>
                        <div class="small text-muted mt-1">Stok Rendah: <?= esc($productStats['low_stock_products']) ?> · Habis: <?= esc($productStats['out_of_stock_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Total Pengguna</div>
                        <div class="h3 fw-bold text-primary mb-0"><?= esc($roleCounts['total']) ?></div>
                        <div class="small text-muted mt-1">Customer: <?= esc($roleCounts['customer']) ?> · Staff: <?= esc($roleCounts['operator'] + $roleCounts['admin']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pesanan Terbaru -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Pesanan Terbaru</h2>
                <a href="<?= site_url('admin/orders') ?>" class="btn btn-outline-primary btn-sm">Lihat Semua Pesanan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status Pesanan</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ord): ?>
                            <?php
                            $oMeta = $statusLabels[$ord['order_status']] ?? ['label' => $ord['order_status'], 'badge' => 'text-bg-secondary'];
                            $pCode = (string) ($ord['payment_status'] ?? 'unpaid');
                            $pMeta = $paymentLabels[$pCode] ?? ['label' => $pCode, 'badge' => 'text-bg-secondary'];
                            ?>
                            <tr>
                                <td><code><?= esc($ord['order_number']) ?></code></td>
                                <td class="small fw-semibold"><?= esc($ord['customer_name']) ?></td>
                                <td class="fw-semibold text-success"><?= esc(ProductModel::formatRupiah($ord['total'])) ?></td>
                                <td><span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span></td>
                                <td><span class="badge <?= esc($pMeta['badge']) ?>"><?= esc($pMeta['label']) ?></span></td>
                                <td class="text-end"><a href="<?= site_url('admin/orders/' . $ord['id_order']) ?>" class="btn btn-outline-primary btn-sm">Detail</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">Belum ada pesanan masuk.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Daftar Pengguna -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Daftar Pengguna Terdaftar (db_shopease.users)</h2>
                <span class="small text-muted">Password tersimpan sebagai hash terenkripsi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Telepon</th>
                            <th>Terdaftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php
                            $badgeClass = match ($user['role']) {
                                'admin'    => 'text-bg-danger',
                                'operator' => 'text-bg-primary',
                                default    => 'text-bg-success',
                            };
                            ?>
                            <tr>
                                <td>#<?= esc($user['id_user']) ?></td>
                                <td class="fw-semibold"><?= esc($user['name']) ?></td>
                                <td><?= esc($user['email']) ?></td>
                                <td><span class="badge <?= $badgeClass ?> text-uppercase"><?= esc($user['role']) ?></span></td>
                                <td><?= esc($user['phone'] ?: '-') ?></td>
                                <td class="small text-muted"><?= esc($user['created_at'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Ringkasan Inventaris Produk -->
        <div class="card border rounded-4 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Peringatan Stok Produk</h2>
                <a href="<?= site_url('admin/products?stock_filter=low') ?>" class="btn btn-outline-primary btn-sm">Kelola Inventaris</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inventoryAlerts as $item): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($item['name']) ?></td>
                                <td><?= esc($item['category_name']) ?></td>
                                <td>
                                    <?php if ((int) $item['stock'] === 0): ?>
                                        <span class="badge text-bg-danger">Habis (0)</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning"><?= esc($item['stock']) ?> unit</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $item['status'] === 'tersedia' ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $item['status'] === 'tersedia' ? 'Tersedia' : 'Tidak Tersedia' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($inventoryAlerts)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">Seluruh stok produk dalam kondisi aman.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
