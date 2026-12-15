<?php

use App\Models\ProductModel;

/** @var array<string, mixed> $product */
/** @var list<array<string, mixed>> $relatedProducts */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="<?= site_url('/') ?>" class="text-decoration-none text-muted">Beranda</a></li>
                <li class="breadcrumb-item"><a href="<?= site_url('kategori/' . $product['category_slug']) ?>" class="text-decoration-none text-muted"><?= esc($product['category_name']) ?></a></li>
                <li class="breadcrumb-item active text-dark" aria-current="page"><?= esc($product['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-5 align-items-start mb-5 pb-4">
            <!-- CozaStore Tall Gallery -->
            <div class="col-lg-6">
                <div class="bg-light overflow-hidden border">
                    <img id="product-main-image" src="<?= ProductModel::assetUrl($product['image']) ?>" alt="<?= esc($product['name']) ?>" class="img-fluid w-100" style="aspect-ratio: 4/5; object-fit: cover;">
                </div>
                <?php if (! empty($gallery) && count($gallery) > 1): ?>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <?php foreach ($gallery as $img): ?>
                            <?php $imgUrl = base_url('uploads/products/' . rawurlencode($img['image'])); ?>
                            <button type="button" class="btn p-0 border overflow-hidden" data-gallery-thumb="<?= esc($imgUrl) ?>">
                                <img src="<?= esc($imgUrl) ?>" alt="<?= esc($product['name']) ?>" style="width: 72px; height: 84px; object-fit: cover;">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- CozaStore Minimalist Info Column -->
            <div class="col-lg-6 pt-lg-2">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <a href="<?= site_url('kategori/' . $product['category_slug']) ?>" class="text-uppercase small fw-semibold text-decoration-none" style="color: var(--coza-accent); letter-spacing: 0.08em;">
                        <?= esc($product['category_name']) ?>
                    </a>
                    <?php if (! empty($product['badge'])): ?>
                        <span class="badge rounded-pill text-bg-dark px-3 py-1"><?= esc($product['badge']) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="h2 fw-semibold mb-3"><?= esc($product['name']) ?></h1>

                <div class="d-flex align-items-baseline gap-3 mb-3">
                    <span class="fs-3 fw-bold text-dark"><?= esc(ProductModel::formatRupiah($product['price'])) ?></span>
                    <?php if (! empty($product['original_price']) && $product['original_price'] > $product['price']): ?>
                        <span class="se-price-old fs-6"><?= esc(ProductModel::formatRupiah($product['original_price'])) ?></span>
                    <?php endif; ?>
                </div>

                <div class="d-flex align-items-center gap-3 small text-muted mb-4 pb-3 border-bottom">
                    <span>Terjual <?= esc($product['sold']) ?> unit</span>
                    <span>·</span>
                    <span class="<?= (int) $product['stock'] > 0 ? 'text-dark fw-semibold' : 'text-danger fw-semibold' ?>">
                        Stok tersedia: <?= esc($product['stock']) ?>
                    </span>
                </div>

                <p class="text-muted mb-4" style="line-height: 1.8;"><?= esc($product['description']) ?></p>

                <form action="<?= site_url('keranjang/tambah') ?>" method="post" class="d-flex flex-wrap align-items-end gap-3 mb-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="slug" value="<?= esc($product['slug']) ?>">

                    <div data-qty-stepper>
                        <label for="detail-qty" class="form-label small text-uppercase text-muted fw-semibold">Kuantitas</label>
                        <div class="input-group" style="width: 145px;">
                            <button class="btn btn-outline-secondary" type="button" data-qty-minus aria-label="Kurangi jumlah">&minus;</button>
                            <input id="detail-qty" type="number" name="quantity" class="form-control text-center" value="1" min="1" max="<?= esc(max(1, (int) $product['stock'])) ?>" required>
                            <button class="btn btn-outline-secondary" type="button" data-qty-plus aria-label="Tambah jumlah">+</button>
                        </div>
                    </div>

                    <div class="flex-grow-1">
                        <button type="submit" class="btn btn-se-primary btn-lg w-100" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>
                            Tambah ke Keranjang
                        </button>
                    </div>
                </form>

                <div class="border-top pt-4 small text-muted d-grid gap-2">
                    <div><strong>Jaminan Harga Tetap:</strong> Harga terkunci sesuai saat pesanan dibuat.</div>
                    <div><strong>Gratis Ongkir Reguler:</strong> Untuk total belanja minimal Rp 500.000.</div>
                    <div><strong>Belanja Aman:</strong> Transaksi terlindungi dengan pelacakan pesanan lengkap.</div>
                </div>
            </div>
        </div>

        <?php if (! empty($relatedProducts)): ?>
            <div class="pt-5 border-top">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="h4 fw-bold text-uppercase mb-0">Produk Terkait</h2>
                    <a href="<?= site_url('katalog') ?>" class="btn btn-se-outline btn-sm">Lihat Semua</a>
                </div>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                    <?php foreach ($relatedProducts as $related): ?>
                        <?= view('frontend/_partials/product_card', ['product' => $related]) ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
