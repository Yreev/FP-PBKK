<?php

use App\Models\ProductModel;

/** @var list<array<string, mixed>> $orders */
/** @var array<string, array{label: string, badge: string}> $statusLabels */
/** @var array<string, array{label: string, badge: string}> $paymentLabels */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Riwayat Pesanan Saya</h1>
                <p class="text-muted small mb-0">Pantau status pembayaran, verifikasi admin, dan pelacakan pengiriman pesanan Anda.</p>
            </div>
            <a href="<?= site_url('katalog') ?>" class="btn btn-se-primary btn-sm">+ Belanja Lagi</a>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="<?= site_url('pesanan') ?>" class="btn btn-sm <?= $selectedStatus === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua</a>
            <?php foreach ($statusLabels as $code => $meta): ?>
                <a href="<?= site_url('pesanan?status=' . $code) ?>"
                    class="btn btn-sm <?= $selectedStatus === $code ? 'btn-dark' : 'btn-outline-secondary' ?>">
                    <?= esc($meta['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div class="card border rounded-4 p-5 text-center shadow-sm">
                <h2 class="h5 fw-bold mb-2">Belum Ada Pesanan</h2>
                <p class="text-muted mb-3">Anda belum memiliki transaksi pada kategori status ini.</p>
                <div><a href="<?= site_url('katalog') ?>" class="btn btn-se-primary">Jelajahi Katalog</a></div>
            </div>
        <?php else: ?>
            <div class="card border rounded-4 shadow-sm overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Pesanan</th>
                                <th>Tanggal</th>
                                <th>Total</th>
                                <th>Status Pesanan</th>
                                <th>Status Pembayaran</th>
                                <th>Pengiriman</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $oMeta = $statusLabels[$order['order_status']] ?? ['label' => $order['order_status'], 'badge' => 'text-bg-secondary'];
                                $pCode = (string) ($order['payment_status'] ?? 'unpaid');
                                $pMeta = $paymentLabels[$pCode] ?? ['label' => $pCode, 'badge' => 'text-bg-secondary'];
                                ?>
                                <tr>
                                    <td class="fw-semibold"><code><?= esc($order['order_number']) ?></code></td>
                                    <td class="small text-muted"><?= esc($order['created_at'] ?: '-') ?></td>
                                    <td class="fw-semibold text-success text-nowrap"><?= esc(ProductModel::formatRupiah($order['total'])) ?></td>
                                    <td><span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span></td>
                                    <td><span class="badge <?= esc($pMeta['badge']) ?>"><?= esc($pMeta['label']) ?></span></td>
                                    <td class="small">
                                        <?php if (! empty($order['tracking_number'])): ?>
                                            <span class="fw-semibold"><?= esc($order['courier']) ?></span><br>
                                            <span class="text-muted"><?= esc($order['tracking_number']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">Belum dikirim</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="<?= site_url('pesanan/' . $order['order_number']) ?>" class="btn btn-se-outline btn-sm">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (isset($pager) && $pager->getPageCount('orders') > 1): ?>
                    <div class="card-footer bg-white py-3 d-flex justify-content-end">
                        <?= $pager->links('orders', 'bootstrap_full') ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
