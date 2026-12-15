<?php

use App\Models\ProductModel;

/** @var list<array<string, mixed>> $cartItems */
/** @var float $subtotal */
/** @var bool $hasUnavailable */
/** @var float $freeShippingLimit */
$currentUser = $currentUser ?? null;
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 pb-3 mb-4 border-bottom">
            <div>
                <h1 class="h3 fw-bold text-uppercase mb-1">Keranjang Belanja</h1>
                <p class="text-muted small mb-0">Periksa kembali produk pilihan Anda sebelum melanjutkan ke pembayaran.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-outline btn-sm">Lanjut Belanja</a>
                <?php if (! empty($cartItems)): ?>
                    <form action="<?= site_url('keranjang/kosongkan') ?>" method="post" data-confirm="Kosongkan seluruh keranjang belanja?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Kosongkan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($cartItems)): ?>
            <div class="border p-5 text-center bg-light">
                <h2 class="h5 fw-bold mb-2">Keranjang Anda Masih Kosong</h2>
                <p class="text-muted small mb-4">Jelajahi katalog koleksi ShopEase dan tambahkan produk pilihan Anda.</p>
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-dark">Mulai Belanja</a>
            </div>
        <?php else: ?>
            <?php if (! empty($hasUnavailable)): ?>
                <div class="alert alert-warning">
                    Beberapa produk di keranjang melebihi stok tersedia atau sudah nonaktif. Sesuaikan kuantitas atau hapus item tersebut sebelum checkout.
                </div>
            <?php endif; ?>

            <div class="row g-5">
                <div class="col-lg-8">
                    <div class="border bg-white">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="small text-uppercase">
                                        <th class="ps-4 py-3">Produk</th>
                                        <th class="py-3">Harga</th>
                                        <th class="py-3" style="min-width: 170px;">Kuantitas</th>
                                        <th class="py-3">Subtotal</th>
                                        <th class="text-end pe-4 py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <?php $p = $item['product']; ?>
                                        <tr>
                                            <td class="ps-4 py-3">
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?= ProductModel::assetUrl($p['image']) ?>" alt="<?= esc($p['name']) ?>" class="border" style="width: 60px; height: 74px; object-fit: cover;">
                                                    <div>
                                                        <a href="<?= site_url('produk/' . $p['slug']) ?>" class="fw-medium text-dark text-decoration-none d-block">
                                                            <?= esc($p['name']) ?>
                                                        </a>
                                                        <small class="text-muted">Stok tersedia: <?= esc($p['stock']) ?></small>
                                                        <?php if (! $item['is_available']): ?>
                                                            <span class="badge text-bg-danger ms-1">Stok tidak cukup</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-nowrap small"><?= esc(ProductModel::formatRupiah($p['price'])) ?></td>
                                            <td>
                                                <form action="<?= site_url('keranjang/update') ?>" method="post" class="d-flex align-items-center gap-1">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="slug" value="<?= esc($p['slug']) ?>">
                                                    <input type="number" name="quantity" min="1" max="<?= esc(max(1, (int) $p['stock'])) ?>"
                                                        value="<?= esc($item['quantity']) ?>" class="form-control form-control-sm text-center" style="width: 68px;"
                                                        aria-label="Kuantitas <?= esc($p['name']) ?>">
                                                    <button type="submit" class="btn btn-outline-dark btn-sm">Ubah</button>
                                                </form>
                                            </td>
                                            <td class="fw-semibold text-dark text-nowrap"><?= esc(ProductModel::formatRupiah($item['line_subtotal'])) ?></td>
                                            <td class="text-end pe-4">
                                                <form action="<?= site_url('keranjang/hapus') ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="slug" value="<?= esc($p['slug']) ?>">
                                                    <button type="submit" class="btn btn-link text-danger small text-decoration-none p-0">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- CozaStore Bordered Cart Totals Box -->
                <div class="col-lg-4">
                    <div class="border bg-white p-4 p-md-5">
                        <h2 class="h5 fw-bold text-uppercase mb-4" style="letter-spacing: 0.04em;">Ringkasan Belanja</h2>
                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom small">
                            <span class="text-muted">Subtotal Produk</span>
                            <span class="fw-semibold"><?= esc(ProductModel::formatRupiah($subtotal)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom small">
                            <span class="text-muted">Ongkir Reguler</span>
                            <?php if ($subtotal >= $freeShippingLimit): ?>
                                <span class="fw-semibold" style="color: var(--coza-accent);">GRATIS ONGKIR</span>
                            <?php else: ?>
                                <span class="text-muted">Rp 15.000 (Gratis &ge; Rp 500rb)</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-4">
                            <span>Total</span>
                            <span><?= esc(ProductModel::formatRupiah($subtotal)) ?></span>
                        </div>

                        <?php if ($currentUser !== null && $currentUser['role'] === 'customer'): ?>
                            <a href="<?= site_url('checkout') ?>" class="btn btn-se-dark w-100 mb-3 <?= ! empty($hasUnavailable) ? 'disabled' : '' ?>">
                                Lanjut ke Checkout
                            </a>
                            <small class="d-block text-muted text-center">
                                Ketersediaan stok dan total akhir dikonfirmasi saat checkout.
                            </small>
                        <?php elseif ($currentUser !== null): ?>
                            <div class="alert alert-light border small mb-0">
                                Anda masuk sebagai <strong><?= esc(strtoupper($currentUser['role'])) ?></strong>. Silakan gunakan akun <strong>Customer</strong> untuk melanjutkan checkout.
                            </div>
                        <?php else: ?>
                            <a href="<?= site_url('login') ?>" class="btn btn-se-dark w-100 mb-3">
                                Masuk untuk Checkout
                            </a>
                            <small class="d-block text-muted text-center">
                                Masuk ke akun Anda agar keranjang tersimpan otomatis dan siap checkout.
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
