<?php

use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;

/** @var array<string, mixed> $order */
$payment  = $order['payment'] ?? [];
$shipment = $order['shipment'] ?? [];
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
                <p class="text-muted small mb-0">Dibuat pada <?= esc($order['created_at'] ?: '-') ?></p>
            </div>
            <a href="<?= site_url('pesanan') ?>" class="btn btn-outline-secondary btn-sm">&larr; Semua Pesanan</a>
        </div>

        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="alert alert-success"><?= esc($success) ?></div>
        <?php endif; ?>
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Rincian Item Snapshot -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Rincian Produk</h2>
                        <span class="small text-muted"><?= esc(count($order['items'])) ?> item</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-end">Harga Satuan</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($item['product_name']) ?></td>
                                        <td class="text-end text-nowrap"><?= esc(ProductModel::formatRupiah($item['price'])) ?></td>
                                        <td class="text-center"><?= esc($item['quantity']) ?></td>
                                        <td class="text-end fw-semibold text-nowrap"><?= esc(ProductModel::formatRupiah($item['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Subtotal Produk</td>
                                    <td class="text-end fw-semibold"><?= esc(ProductModel::formatRupiah($order['subtotal'])) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end text-muted">Ongkos Kirim (<?= esc(ucfirst($order['shipping_method'])) ?>)</td>
                                    <td class="text-end fw-semibold"><?= esc(ProductModel::formatRupiah($order['shipping_cost'])) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold fs-6">Total Tagihan</td>
                                    <td class="text-end fw-bold fs-5 text-success"><?= esc(ProductModel::formatRupiah($order['total'])) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Alamat & Informasi Pengiriman -->
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">Alamat &amp; Status Pengiriman</h2>
                        <span class="badge <?= esc($sMeta['badge']) ?>"><?= esc($sMeta['label']) ?></span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="small text-muted mb-1">Penerima</div>
                                <div class="fw-semibold"><?= esc($order['recipient_name']) ?></div>
                                <div class="small text-muted"><?= esc($order['recipient_phone']) ?></div>
                                <div class="small mt-1">
                                    <?= esc($order['shipping_address']) ?><br>
                                    <?= esc($order['shipping_city']) ?>, <?= esc($order['shipping_province']) ?> <?= esc($order['shipping_postal_code']) ?>
                                </div>
                                <?php if (! empty($order['notes'])): ?>
                                    <div class="small text-muted mt-2"><strong>Catatan:</strong> <?= esc($order['notes']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <div class="small text-muted mb-1">Pelacakan Kurir</div>
                                <?php if (! empty($shipment['tracking_number'])): ?>
                                    <div class="fw-semibold"><?= esc($shipment['courier']) ?></div>
                                    <div class="small">No. Resi: <code><?= esc($shipment['tracking_number']) ?></code></div>
                                    <div class="small text-muted mt-1">Dikirim: <?= esc($shipment['shipped_at'] ?: '-') ?></div>
                                    <?php if (! empty($shipment['delivered_at'])): ?>
                                        <div class="small text-success">Diterima: <?= esc($shipment['delivered_at']) ?></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <p class="small text-muted mb-0">Nomor resi akan tampil di sini setelah Operator mengirimkan paket Anda.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Riwayat Status (Audit Trail) -->
                <div class="card border rounded-4 shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Linimasa Pesanan</h2>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($order['logs'] as $log): ?>
                                <li class="border-start border-2 border-success ps-3 pb-3">
                                    <div class="small text-muted"><?= esc($log['created_at'] ?: '-') ?> · <span class="text-uppercase"><?= esc($log['actor_role']) ?></span></div>
                                    <div class="fw-semibold small"><?= esc($log['to_status']) ?></div>
                                    <?php if (! empty($log['note'])): ?>
                                        <div class="small text-muted"><?= esc($log['note']) ?></div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Panel Pembayaran & Aksi Customer -->
            <div class="col-lg-4">
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Pembayaran Manual</h2>
                    </div>
                    <div class="card-body">
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="small text-muted">Metode Pembayaran</div>
                            <div class="fw-semibold"><?= esc($payInfo['label']) ?></div>
                            <div class="small text-dark mt-1"><?= esc($payInfo['account']) ?></div>
                            <div class="small text-muted mt-2">Jumlah Transfer</div>
                            <div class="fs-5 fw-bold text-success"><?= esc(ProductModel::formatRupiah($payment['amount'] ?? $order['total'])) ?></div>
                        </div>

                        <?php if ($pCode === PaymentModel::STATUS_REJECTED && ! empty($payment['rejection_note'])): ?>
                            <div class="alert alert-danger small">
                                <strong>Bukti sebelumnya ditolak:</strong><br>
                                <?= esc($payment['rejection_note']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($payment['proof_file'])): ?>
                            <div class="mb-3">
                                <a href="<?= site_url('bukti-pembayaran/' . $order['order_number']) ?>" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-outline-primary btn-sm w-100">
                                    Lihat Bukti Pembayaran Terunggah
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if (
                            $order['order_status'] === OrderModel::STATUS_PENDING_PAYMENT
                            && in_array($pCode, [PaymentModel::STATUS_UNPAID, PaymentModel::STATUS_REJECTED], true)
                        ): ?>
                            <form action="<?= site_url('pesanan/' . $order['order_number'] . '/bayar') ?>" method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div class="mb-3">
                                    <label for="proof-file" class="form-label small fw-semibold">Unggah Bukti Transfer</label>
                                    <input id="proof-file" type="file" name="proof_file" class="form-control form-control-sm"
                                        accept="image/jpeg,image/png,image/webp,application/pdf" required data-preview-target="#proof-preview">
                                    <small class="text-muted d-block mt-1">JPG, PNG, WEBP, atau PDF. Maksimal 2 MB.</small>
                                    <div id="proof-preview" class="row g-2 mt-2 d-none"></div>
                                </div>
                                <button type="submit" class="btn btn-se-primary w-100">Kirim Bukti Pembayaran</button>
                            </form>
                        <?php elseif ($order['order_status'] === OrderModel::STATUS_WAITING_VERIFICATION): ?>
                            <div class="alert alert-info small mb-0">
                                Bukti pembayaran sedang diperiksa oleh Administrator ShopEase.
                            </div>
                        <?php elseif ($pCode === PaymentModel::STATUS_VERIFIED): ?>
                            <div class="alert alert-success small mb-0">
                                Pembayaran telah terverifikasi pada <?= esc($payment['verified_at'] ?: '-') ?>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($order['order_status'] === OrderModel::STATUS_SHIPPED): ?>
                    <div class="card border border-success rounded-4 shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h6 fw-bold mb-2">Konfirmasi Penerimaan</h2>
                            <p class="small text-muted mb-3">Sudah menerima paket Anda dengan baik? Konfirmasi untuk menyelesaikan pesanan.</p>
                            <form action="<?= site_url('pesanan/' . $order['order_number'] . '/selesai') ?>" method="post" data-confirm="Tandai pesanan ini telah diterima dan selesai?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success w-100">Pesanan Diterima (Selesai)</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($order['order_status'] === OrderModel::STATUS_PENDING_PAYMENT): ?>
                    <div class="card border rounded-4 shadow-sm">
                        <div class="card-body">
                            <h2 class="h6 fw-bold mb-2">Batalkan Pesanan</h2>
                            <p class="small text-muted mb-3">Pembatalan hanya dapat dilakukan sebelum pembayaran diverifikasi. Stok akan otomatis dikembalikan.</p>
                            <form action="<?= site_url('pesanan/' . $order['order_number'] . '/batal') ?>" method="post" data-confirm="Batalkan pesanan ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reason" value="Dibatalkan oleh customer sebelum pembayaran.">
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
