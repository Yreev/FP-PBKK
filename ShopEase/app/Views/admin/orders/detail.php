<?php

use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;

$payment  = $order['payment'] ?? [];
$shipment = $order['shipment'] ?? [];
$isAdmin  = ($currentUser['role'] ?? '') === 'admin';
$oMeta    = $statusLabels[$order['order_status']] ?? ['label' => $order['order_status'], 'badge' => 'text-bg-secondary'];
$pCode    = (string) ($payment['payment_status'] ?? 'unpaid');
$pMeta    = $paymentLabels[$pCode] ?? ['label' => $pCode, 'badge' => 'text-bg-secondary'];
$sCode    = (string) ($shipment['shipment_status'] ?? 'pending');
$sMeta    = $shipmentLabels[$sCode] ?? ['label' => $sCode, 'badge' => 'text-bg-secondary'];
$payInfo  = $paymentMethods[$payment['method'] ?? 'transfer_bca'] ?? ['label' => 'Transfer Manual', 'account' => '-'];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h1 class="h3 fw-bold mb-0">Pesanan <code><?= esc($order['order_number']) ?></code></h1>
                    <span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span>
                    <span class="badge <?= esc($pMeta['badge']) ?>">Bayar: <?= esc($pMeta['label']) ?></span>
                </div>
                <p class="text-muted small mb-0">Pelanggan: <strong><?= esc($order['customer_name']) ?></strong> (<?= esc($order['customer_email']) ?>) · <?= esc($order['created_at'] ?: '-') ?></p>
            </div>
            <a href="<?= site_url('admin/orders') ?>" class="btn btn-outline-secondary btn-sm">&larr; Daftar Pesanan</a>
        </div>

        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Rincian Item -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Item Pesanan (Snapshot Harga)</h2>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-end">Harga Snapshot</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($item['product_name']) ?></td>
                                        <td class="text-end"><?= esc(ProductModel::formatRupiah($item['price'])) ?></td>
                                        <td class="text-center"><?= esc($item['quantity']) ?></td>
                                        <td class="text-end fw-semibold"><?= esc(ProductModel::formatRupiah($item['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Subtotal</td>
                                    <td class="text-end fw-semibold"><?= esc(ProductModel::formatRupiah($order['subtotal'])) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Ongkir (<?= esc(ucfirst($order['shipping_method'])) ?>)</td>
                                    <td class="text-end fw-semibold"><?= esc(ProductModel::formatRupiah($order['shipping_cost'])) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">Total</td>
                                    <td class="text-end fw-bold fs-5 text-success"><?= esc(ProductModel::formatRupiah($order['total'])) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Alamat Tujuan -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Informasi Pengiriman</h2>
                    </div>
                    <div class="card-body small">
                        <div class="fw-semibold"><?= esc($order['recipient_name']) ?> (<?= esc($order['recipient_phone']) ?>)</div>
                        <div class="text-muted">
                            <?= esc($order['shipping_address']) ?>, <?= esc($order['shipping_city']) ?>, <?= esc($order['shipping_province']) ?> <?= esc($order['shipping_postal_code']) ?>
                        </div>
                        <?php if (! empty($order['notes'])): ?>
                            <div class="mt-2"><strong>Catatan Pelanggan:</strong> <?= esc($order['notes']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Audit Trail -->
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Audit Trail Status Pesanan (BR-012)</h2>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($order['logs'] as $log): ?>
                                <li class="border-start border-2 border-primary ps-3 pb-3">
                                    <div class="small text-muted">
                                        <?= esc($log['created_at'] ?: '-') ?> ·
                                        <strong><?= esc($log['actor_name'] ?: 'Sistem') ?></strong>
                                        (<span class="text-uppercase"><?= esc($log['actor_role']) ?></span>)
                                    </div>
                                    <div class="small fw-semibold">
                                        [<?= esc($log['event_type']) ?>]
                                        <?= $log['from_status'] ? esc($log['from_status']) . ' → ' : '' ?><?= esc($log['to_status']) ?>
                                    </div>
                                    <?php if (! empty($log['note'])): ?>
                                        <div class="small text-muted"><?= esc($log['note']) ?></div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Kolom Aksi Admin & Operator -->
            <div class="col-lg-4">
                <!-- 1. Verifikasi Pembayaran (Admin Only - BR-007) -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Verifikasi Pembayaran</h2>
                        <span class="badge <?= esc($pMeta['badge']) ?>"><?= esc($pMeta['label']) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="small mb-2"><strong>Metode:</strong> <?= esc($payInfo['label']) ?></div>
                        <div class="small mb-3"><strong>Nominal:</strong> <?= esc(ProductModel::formatRupiah($payment['amount'] ?? $order['total'])) ?></div>

                        <?php if (! empty($payment['proof_file'])): ?>
                            <div class="mb-3">
                                <a href="<?= site_url('bukti-pembayaran/' . $order['order_number']) ?>" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-outline-primary btn-sm w-100">
                                    Buka Bukti Pembayaran (Privat)
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-light border small mb-3">Customer belum mengunggah bukti pembayaran.</div>
                        <?php endif; ?>

                        <?php if ($isAdmin && $pCode === PaymentModel::STATUS_SUBMITTED && $order['order_status'] === OrderModel::STATUS_WAITING_VERIFICATION): ?>
                            <form action="<?= site_url('admin/orders/' . $order['id_order'] . '/verify-payment') ?>" method="post" class="mb-3"
                                data-confirm="Setujui pembayaran ini dan teruskan pesanan ke tahap Diproses?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success w-100">Setujui &amp; Verifikasi Pembayaran</button>
                            </form>

                            <form action="<?= site_url('admin/orders/' . $order['id_order'] . '/reject-payment') ?>" method="post" class="border-top pt-3">
                                <?= csrf_field() ?>
                                <label for="reject-note" class="form-label small fw-semibold text-danger">Tolak Bukti Pembayaran</label>
                                <textarea id="reject-note" name="rejection_note" rows="2" class="form-control form-control-sm mb-2"
                                    placeholder="Alasan penolakan (contoh: nominal tidak sesuai)..." minlength="5" required></textarea>
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Tolak Bukti Pembayaran</button>
                            </form>
                        <?php elseif (! $isAdmin && $pCode === PaymentModel::STATUS_SUBMITTED): ?>
                            <div class="alert alert-info small mb-0">
                                Sesuai BR-007, verifikasi pembayaran hanya dapat dilakukan oleh <strong>Administrator</strong>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Pengemasan & Pengiriman (Admin & Operator - AC-12) -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Pemenuhan &amp; Pengiriman</h2>
                        <span class="badge <?= esc($sMeta['badge']) ?>"><?= esc($sMeta['label']) ?></span>
                    </div>
                    <div class="card-body">
                        <?php if (
                            $pCode === PaymentModel::STATUS_VERIFIED
                            && in_array($order['order_status'], [OrderModel::STATUS_PROCESSING, OrderModel::STATUS_SHIPPED], true)
                        ): ?>
                            <form action="<?= site_url('admin/orders/' . $order['id_order'] . '/shipment') ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="mb-2">
                                    <label for="ship-status" class="form-label small fw-semibold">Status Pengiriman</label>
                                    <select id="ship-status" name="shipment_status" class="form-select form-select-sm" required>
                                        <option value="packed" <?= $sCode === 'packed' ? 'selected' : '' ?>>Dikemas (Packed)</option>
                                        <option value="shipped" <?= $sCode === 'shipped' ? 'selected' : '' ?>>Dikirim (Shipped)</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label for="ship-courier" class="form-label small fw-semibold">Ekspedisi / Kurir</label>
                                    <input id="ship-courier" type="text" name="courier" class="form-control form-control-sm"
                                        value="<?= esc($shipment['courier'] ?? '') ?>" placeholder="JNE / J&T / SiCepat">
                                </div>
                                <div class="mb-3">
                                    <label for="ship-tracking" class="form-label small fw-semibold">Nomor Resi</label>
                                    <input id="ship-tracking" type="text" name="tracking_number" class="form-control form-control-sm"
                                        value="<?= esc($shipment['tracking_number'] ?? '') ?>" placeholder="Contoh: JNE0123456789">
                                </div>
                                <button type="submit" class="btn btn-se-primary btn-sm w-100">Simpan Pembaruan Pengiriman</button>
                            </form>

                            <?php if ($order['order_status'] === OrderModel::STATUS_SHIPPED): ?>
                                <form action="<?= site_url('admin/orders/' . $order['id_order'] . '/complete') ?>" method="post" class="mt-3 pt-3 border-top"
                                    data-confirm="Tandai pesanan telah diterima pelanggan dan Selesai?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-success btn-sm w-100">Tandai Pesanan Selesai</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="small text-muted mb-0">
                                <?php if (! empty($shipment['tracking_number'])): ?>
                                    Kurir: <strong><?= esc($shipment['courier']) ?></strong><br>
                                    Resi: <code><?= esc($shipment['tracking_number']) ?></code>
                                <?php else: ?>
                                    Formulir pengiriman aktif setelah pembayaran diverifikasi oleh Administrator.
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3. Pembatalan Admin (Hanya sebelum terbayar - BR-011) -->
                <?php if ($isAdmin && $pCode !== PaymentModel::STATUS_VERIFIED && $order['order_status'] !== OrderModel::STATUS_CANCELLED): ?>
                    <div class="card border border-danger-subtle rounded-4 shadow-sm">
                        <div class="card-body">
                            <h2 class="h6 fw-bold text-danger mb-2">Batalkan Pesanan</h2>
                            <p class="small text-muted mb-2">Pesanan yang belum terverifikasi bayar dapat dibatalkan dan stok akan dikembalikan otomatis.</p>
                            <form action="<?= site_url('admin/orders/' . $order['id_order'] . '/cancel') ?>" method="post"
                                data-confirm="Batalkan pesanan ini dan kembalikan stok?">
                                <?= csrf_field() ?>
                                <input type="text" name="cancelled_reason" class="form-control form-control-sm mb-2" placeholder="Alasan pembatalan..." required>
                                <button type="submit" class="btn btn-outline-danger btn-sm w-100">Batalkan Pesanan</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
