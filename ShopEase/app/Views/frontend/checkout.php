<?php

use App\Models\ProductModel;

/** @var list<array<string, mixed>> $cartItems */
/** @var list<array<string, mixed>> $addresses */
/** @var float $subtotal */
/** @var array<string, array{label: string, cost: float}> $shippingMethods */
/** @var array<string, array{label: string, account: string}> $paymentMethods */
/** @var string $checkoutToken */
/** @var float $freeShippingLimit */
$account = $account ?? [];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Checkout Pesanan</h1>
                <p class="text-muted small mb-0">Konfirmasi alamat pengiriman, pilih kurir &amp; metode pembayaran. Total dihitung ulang oleh server.</p>
            </div>
            <a href="<?= site_url('keranjang') ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali ke Keranjang</a>
        </div>

        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger"><?= esc($error) ?></div>
        <?php endif; ?>

        <?php if ($errors = session()->getFlashdata('errors')): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ((array) $errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('checkout/proses') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="checkout_token" value="<?= esc($checkoutToken) ?>">

            <div class="row g-4">
                <div class="col-lg-7">
                    <!-- 1. Alamat Pengiriman -->
                    <div class="card border rounded-4 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 fw-bold mb-0">1. Alamat Pengiriman</h2>
                        </div>
                        <div class="card-body">
                            <?php if (! empty($addresses)): ?>
                                <div class="mb-3">
                                    <?php foreach ($addresses as $idx => $addr): ?>
                                        <label class="d-flex align-items-start gap-2 border rounded-3 p-3 mb-2">
                                            <input type="radio" name="id_address" value="<?= esc($addr['id_address']) ?>"
                                                class="form-check-input mt-1" data-address-radio
                                                <?= ($idx === 0 && ! old('id_address')) || (string) old('id_address') === (string) $addr['id_address'] ? 'checked' : '' ?>>
                                            <span>
                                                <span class="fw-semibold d-block">
                                                    <?= esc($addr['label']) ?> · <?= esc($addr['recipient_name']) ?> (<?= esc($addr['phone']) ?>)
                                                    <?php if ((int) $addr['is_default'] === 1): ?>
                                                        <span class="badge text-bg-success ms-1">Utama</span>
                                                    <?php endif; ?>
                                                </span>
                                                <span class="small text-muted">
                                                    <?= esc($addr['address']) ?>, <?= esc($addr['city']) ?>, <?= esc($addr['province']) ?> <?= esc($addr['postal_code']) ?>
                                                </span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>

                                    <label class="d-flex align-items-center gap-2 border rounded-3 p-3">
                                        <input type="radio" name="id_address" value="0" class="form-check-input" data-address-radio
                                            <?= (string) old('id_address') === '0' ? 'checked' : '' ?>>
                                        <span class="fw-semibold">Gunakan Alamat Pengiriman Baru</span>
                                    </label>
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="id_address" value="0">
                            <?php endif; ?>

                            <div id="new-address-fields" class="<?= ! empty($addresses) && (string) old('id_address') !== '0' ? 'd-none' : '' ?>">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="co-recipient" class="form-label small fw-semibold">Nama Penerima *</label>
                                        <input id="co-recipient" type="text" name="recipient_name" class="form-control"
                                            value="<?= esc(old('recipient_name', $account['name'] ?? '')) ?>" data-required-when-new>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="co-phone" class="form-label small fw-semibold">No. Telepon *</label>
                                        <input id="co-phone" type="text" name="recipient_phone" class="form-control"
                                            value="<?= esc(old('recipient_phone', $account['phone'] ?? '')) ?>" data-required-when-new>
                                    </div>
                                    <div class="col-12">
                                        <label for="co-address" class="form-label small fw-semibold">Alamat Lengkap *</label>
                                        <textarea id="co-address" name="shipping_address" rows="2" class="form-control"
                                            data-required-when-new><?= esc(old('shipping_address', $account['address'] ?? '')) ?></textarea>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="co-city" class="form-label small fw-semibold">Kota / Kabupaten *</label>
                                        <input id="co-city" type="text" name="shipping_city" class="form-control"
                                            value="<?= esc(old('shipping_city', 'Surabaya')) ?>" data-required-when-new>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="co-province" class="form-label small fw-semibold">Provinsi *</label>
                                        <input id="co-province" type="text" name="shipping_province" class="form-control"
                                            value="<?= esc(old('shipping_province', 'Jawa Timur')) ?>" data-required-when-new>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="co-postal" class="form-label small fw-semibold">Kode Pos *</label>
                                        <input id="co-postal" type="text" name="shipping_postal_code" class="form-control"
                                            value="<?= esc(old('shipping_postal_code', '60111')) ?>" data-required-when-new>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input id="co-save-addr" type="checkbox" name="save_address" value="1" class="form-check-input" checked>
                                            <label for="co-save-addr" class="form-check-label small">Simpan alamat ini ke buku alamat akun saya</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Pengiriman & Pembayaran -->
                    <div class="card border rounded-4 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 fw-bold mb-0">2. Metode Pengiriman &amp; Pembayaran</h2>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Pilih Pengiriman</label>
                                <?php foreach ($shippingMethods as $code => $meta): ?>
                                    <?php $effectiveCost = ($code === 'reguler' && $subtotal >= $freeShippingLimit) ? 0 : $meta['cost']; ?>
                                    <label class="d-flex justify-content-between align-items-center border rounded-3 p-3 mb-2">
                                        <span class="d-flex align-items-center gap-2">
                                            <input type="radio" name="shipping_method" value="<?= esc($code) ?>" class="form-check-input"
                                                <?= old('shipping_method', 'reguler') === $code ? 'checked' : '' ?>>
                                            <span class="fw-semibold"><?= esc($meta['label']) ?></span>
                                        </span>
                                        <span class="fw-semibold <?= $effectiveCost === 0 ? 'text-success' : '' ?>">
                                            <?= $effectiveCost === 0 ? 'GRATIS' : esc(ProductModel::formatRupiah($effectiveCost)) ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Metode Pembayaran (Verifikasi Manual)</label>
                                <?php foreach ($paymentMethods as $code => $meta): ?>
                                    <label class="d-flex align-items-start gap-2 border rounded-3 p-3 mb-2">
                                        <input type="radio" name="payment_method" value="<?= esc($code) ?>" class="form-check-input mt-1"
                                            <?= old('payment_method', 'transfer_bca') === $code ? 'checked' : '' ?>>
                                        <span>
                                            <span class="fw-semibold d-block"><?= esc($meta['label']) ?></span>
                                            <span class="small text-muted"><?= esc($meta['account']) ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <div>
                                <label for="co-notes" class="form-label small fw-semibold">Catatan Pesanan (Opsional)</label>
                                <textarea id="co-notes" name="notes" rows="2" class="form-control" maxlength="500"
                                    placeholder="Contoh: Kirim di jam kerja atau warna alternatif..."><?= esc(old('notes')) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Pesanan -->
                <div class="col-lg-5">
                    <div class="card border rounded-4 shadow-sm">
                        <div class="card-header bg-white py-3">
                            <h2 class="h6 fw-bold mb-0">Ringkasan Pesanan (<?= esc(count($cartItems)) ?> Item)</h2>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush mb-3">
                                <?php foreach ($cartItems as $item): ?>
                                    <?php $p = $item['product']; ?>
                                    <li class="list-group-item px-0 d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-semibold small"><?= esc($p['name']) ?></div>
                                            <div class="small text-muted"><?= esc($item['quantity']) ?> &times; <?= esc(ProductModel::formatRupiah($p['price'])) ?></div>
                                        </div>
                                        <span class="fw-semibold small text-nowrap"><?= esc(ProductModel::formatRupiah($item['line_subtotal'])) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="d-flex justify-content-between mb-2 small">
                                <span class="text-muted">Subtotal Produk</span>
                                <span class="fw-semibold"><?= esc(ProductModel::formatRupiah($subtotal)) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-3 pb-3 border-bottom small">
                                <span class="text-muted">Estimasi Ongkir (Reguler)</span>
                                <span class="fw-semibold">
                                    <?= $subtotal >= $freeShippingLimit ? 'Rp 0 (Gratis)' : 'Rp 15.000' ?>
                                </span>
                            </div>

                            <button type="submit" class="btn btn-se-primary btn-lg w-100 mb-2">
                                Buat Pesanan Sekarang
                            </button>
                            <small class="d-block text-muted text-center">
                                Harga snapshot, ongkir, dan pengurangan stok diproses dalam transaksi database atomik (BR-004, BR-010).
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
