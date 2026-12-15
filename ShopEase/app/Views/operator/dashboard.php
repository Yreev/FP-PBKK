<?php

use App\Models\ProductModel;

$productStats     = $productStats ?? ['total_products' => 0, 'low_stock_products' => 0, 'out_of_stock_products' => 0];
$orderStats       = $orderStats ?? ['processing' => 0, 'shipped' => 0];
$fulfillmentQueue = $fulfillmentQueue ?? [];
$lowStockLimit    = (int) ($lowStockLimit ?? 5);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle mb-2">Role: Operator</span>
                <h1 class="h2 fw-bold mb-1">Dashboard Operator ShopEase</h1>
                <p class="text-muted mb-0">
                    Halo, <strong><?= esc($currentUser['name'] ?? 'Operator') ?></strong> (<?= esc($currentUser['email'] ?? '') ?>). Kelola pengemasan pesanan, input nomor resi, dan pantauan stok harian.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/orders') ?>" class="btn btn-se-primary">Kelola Pengiriman</a>
                <a href="<?= site_url('admin/products') ?>" class="btn btn-se-outline">Kelola Produk</a>
                <a href="<?= site_url('admin/categories') ?>" class="btn btn-outline-secondary">Kategori</a>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Perlu Dikemas / Kirim</div>
                        <div class="h3 fw-bold text-primary mb-0"><?= esc($orderStats['processing']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Sedang Dikirim</div>
                        <div class="h3 fw-bold text-success mb-0"><?= esc($orderStats['shipped']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Stok Rendah (&le; <?= esc($lowStockLimit) ?>)</div>
                        <div class="h3 fw-bold text-warning mb-0"><?= esc($productStats['low_stock_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body">
                        <div class="small text-muted mb-1">Stok Habis (0)</div>
                        <div class="h3 fw-bold text-danger mb-0"><?= esc($productStats['out_of_stock_products']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Antrean Pengiriman Operator -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Antrean Pemenuhan &amp; Pengiriman Pesanan</h2>
                <a href="<?= site_url('admin/orders?order_status=processing') ?>" class="btn btn-outline-primary btn-sm">Semua Pesanan</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. Pesanan</th>
                            <th>Penerima</th>
                            <th>Status</th>
                            <th>Kurir / Resi</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($fulfillmentQueue as $ord): ?>
                            <?php $oMeta = $statusLabels[$ord['order_status']] ?? ['label' => $ord['order_status'], 'badge' => 'text-bg-secondary']; ?>
                            <tr>
                                <td><code><?= esc($ord['order_number']) ?></code></td>
                                <td class="small fw-semibold"><?= esc($ord['recipient_name']) ?> · <?= esc($ord['shipping_city']) ?></td>
                                <td><span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span></td>
                                <td class="small">
                                    <?= ! empty($ord['tracking_number']) ? esc($ord['courier'] . ' · ' . $ord['tracking_number']) : '<span class="text-muted">Belum diinput</span>' ?>
                                </td>
                                <td class="text-end">
                                    <a href="<?= site_url('admin/orders/' . $ord['id_order']) ?>" class="btn btn-se-primary btn-sm">Proses Kirim</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($fulfillmentQueue)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Tidak ada antrean pengiriman saat ini.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Antrean Pantauan Stok -->
        <div class="card border rounded-4 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0">Antrean Pantauan Stok Produk (Stok &le; <?= esc($lowStockLimit) ?>)</h2>
                <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-primary btn-sm">Buka Product Management</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Stok Tersisa</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($lowStockProducts as $product): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($product['name']) ?></td>
                                <td><?= esc($product['category_name']) ?></td>
                                <td><?= esc(ProductModel::formatRupiah($product['price'])) ?></td>
                                <td>
                                    <span class="badge <?= (int) $product['stock'] === 0 ? 'text-bg-danger' : 'text-bg-warning' ?>">
                                        <?= (int) $product['stock'] === 0 ? 'Habis (0)' : esc($product['stock']) . ' unit' ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= site_url('admin/products/edit/' . $product['id_product']) ?>" class="btn btn-warning btn-sm">Edit / Restock</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($lowStockProducts)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Seluruh stok produk dalam kondisi aman.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
