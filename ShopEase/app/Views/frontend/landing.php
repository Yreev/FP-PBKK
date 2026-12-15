<?php

use App\Models\ProductModel;

/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $featuredProducts */
/** @var array<string, mixed>|null $spotlightProduct */
/** @var list<array<string, string>> $valueProps */
/** @var list<array<string, string>> $orderSteps */
/** @var list<array<string, string>> $orderStatuses */

$bannerPhotos = [
    'assets/img/coza/banner-01.jpg',
    'assets/img/coza/banner-02.jpg',
    'assets/img/coza/banner-03.jpg',
];
$topBanners = array_slice($categories, 0, 3);
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>

<!-- 1. CozaStore Full-Bleed Editorial Hero Slider -->
<section class="coza-hero" data-coza-slider aria-label="Sorotan koleksi ShopEase">
    <!-- Slide 1 -->
    <div class="coza-slide is-active" data-coza-slide style="background-image: url('<?= ProductModel::assetUrl('assets/img/coza/slide-01.jpg') ?>');">
        <div class="container">
            <div class="coza-slide-inner">
                <span class="coza-slide-eyebrow">Koleksi Pilihan 2026</span>
                <h1 class="coza-slide-title">New Season<br>Essentials</h1>
                <p class="coza-slide-desc">
                    Belanja Kebutuhan Harian Lebih Mudah, Cepat, dan Terpercaya — koleksi pilihan terbaik, pembayaran mudah, hingga pelacakan pengiriman transparan.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= site_url('katalog') ?>" class="btn btn-se-primary btn-lg">Belanja Sekarang</a>
                    <a href="#produk-unggulan" class="btn btn-se-outline btn-lg">Lihat Koleksi</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Slide 2 -->
    <div class="coza-slide" data-coza-slide style="background-image: url('<?= ProductModel::assetUrl('assets/img/coza/slide-02.jpg') ?>');">
        <div class="container">
            <div class="coza-slide-inner">
                <span class="coza-slide-eyebrow">Gaya Hidup &amp; Perangkat Modern</span>
                <h2 class="coza-slide-title">Curated<br>Collection</h2>
                <p class="coza-slide-desc">
                    Nikmati gratis ongkir reguler untuk setiap transaksi minimal Rp 500.000 ke seluruh Indonesia.
                </p>
                <a href="<?= site_url('katalog?sort=terlaris') ?>" class="btn btn-se-dark btn-lg">Produk Terlaris</a>
            </div>
        </div>
    </div>

    <!-- Slide 3 -->
    <div class="coza-slide" data-coza-slide style="background-image: url('<?= ProductModel::assetUrl('assets/img/coza/slide-03.jpg') ?>');">
        <div class="container">
            <div class="coza-slide-inner">
                <span class="coza-slide-eyebrow">Kualitas &amp; Stok Real-Time</span>
                <h2 class="coza-slide-title">New<br>Arrivals</h2>
                <p class="coza-slide-desc">
                    <?= esc($totalActiveItems ?? count($featuredProducts)) ?>+ produk aktif siap kirim langsung dari gudang operasional ShopEase.
                </p>
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-primary btn-lg">Jelajahi Katalog</a>
            </div>
        </div>
    </div>

    <button type="button" class="coza-hero-nav coza-hero-prev" data-coza-prev aria-label="Slide sebelumnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
    </button>
    <button type="button" class="coza-hero-nav coza-hero-next" data-coza-next aria-label="Slide berikutnya">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
    </button>

    <div class="coza-hero-dots" role="tablist" aria-label="Pilih slide">
        <button type="button" class="coza-hero-dot is-active" data-coza-dot aria-label="Slide 1"></button>
        <button type="button" class="coza-hero-dot" data-coza-dot aria-label="Slide 2"></button>
        <button type="button" class="coza-hero-dot" data-coza-dot aria-label="Slide 3"></button>
    </div>
</section>

<!-- 2. CozaStore 3-Column Editorial Category Banners -->
<section id="kategori" class="py-5 mt-3">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <h2 class="coza-section-title mb-1">Pilih Sesuai Kebutuhan Anda</h2>
                <p class="text-muted small mb-0">Jelajahi kategori aktif terkurasi di katalog ShopEase.</p>
            </div>
            <a href="<?= site_url('katalog') ?>" class="text-decoration-none fw-semibold small text-uppercase" style="letter-spacing: 0.06em;">
                Semua Kategori &rarr;
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($topBanners as $idx => $cat): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="coza-banner">
                        <img src="<?= ProductModel::assetUrl($bannerPhotos[$idx] ?? 'assets/img/coza/banner-01.jpg') ?>" alt="<?= esc($cat['name']) ?>">
                        <a href="<?= site_url('kategori/' . $cat['slug']) ?>" class="coza-banner-overlay">
                            <div>
                                <div class="coza-banner-title"><?= esc($cat['name']) ?></div>
                                <div class="coza-banner-sub mt-1"><?= esc($cat['product_count']) ?> Produk Aktif</div>
                            </div>
                            <span class="coza-banner-cta">Belanja Sekarang</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (count($categories) > 3): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-4">
                <span class="small text-muted me-2">Kategori lainnya:</span>
                <?php foreach (array_slice($categories, 3) as $extraCat): ?>
                    <a href="<?= site_url('kategori/' . $extraCat['slug']) ?>" class="se-status-chip text-decoration-none">
                        <?= esc($extraCat['name']) ?> (<?= esc($extraCat['product_count']) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- 3. CozaStore Product Overview Grid -->
<section id="produk-unggulan" class="py-5">
    <div class="container">
        <div class="mb-3">
            <h2 class="coza-section-title mb-2">Produk Unggulan ShopEase</h2>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-2 border-bottom">
            <div class="d-flex flex-wrap align-items-center" role="group" aria-label="Filter kategori produk unggulan">
                <button type="button" class="se-filter-pill active" data-category-filter="all">Semua Produk</button>
                <?php foreach ($categories as $category): ?>
                    <button type="button" class="se-filter-pill" data-category-filter="<?= esc($category['slug']) ?>">
                        <?= esc($category['name']) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-open-search>
                    Cari Produk
                </button>
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-outline btn-sm">Lihat Semua</a>
            </div>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4 mt-2">
            <?php foreach ($featuredProducts as $product): ?>
                <?= view('frontend/_partials/product_card', ['product' => $product]) ?>
            <?php endforeach; ?>
        </div>

        <div id="landing-filter-empty" class="text-center py-5 d-none">
            <p class="text-muted mb-0">Belum ada produk unggulan pada kategori ini. Silakan lihat halaman katalog lengkap.</p>
        </div>

        <div class="text-center mt-5">
            <a href="<?= site_url('katalog') ?>" class="btn btn-se-dark btn-lg">Lihat Semua Produk</a>
        </div>
    </div>
</section>

<!-- 4. Editorial Value Props & Order Journey Strip -->
<section id="cara-belanja" class="coza-editorial-strip py-5 mt-4">
    <div class="container py-3">
        <div class="row g-4 mb-5">
            <?php foreach ($valueProps as $prop): ?>
                <div class="col-md-6 col-lg-3">
                    <div class="h-100 p-4 bg-white border">
                        <div class="mb-3 text-dark">
                            <?= view('frontend/_partials/icon', ['icon' => $prop['icon']]) ?>
                        </div>
                        <h3 class="h6 fw-bold mb-2"><?= esc($prop['title']) ?></h3>
                        <p class="small text-muted mb-0"><?= esc($prop['description']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mb-4">
            <h2 class="h3 fw-bold text-uppercase mb-1">Cara Belanja di ShopEase</h2>
            <p class="small text-muted mb-0">Alur transaksi transparan dari pemilihan katalog hingga paket diterima.</p>
        </div>

        <div class="row g-3 mb-4">
            <?php foreach ($orderSteps as $step): ?>
                <div class="col-sm-6 col-lg-3">
                    <div class="bg-white border p-4 h-100">
                        <span class="se-step-num mb-3"><?= esc($step['step']) ?></span>
                        <h3 class="h6 fw-bold mb-2"><?= esc($step['title']) ?></h3>
                        <p class="small text-muted mb-0"><?= esc($step['description']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 pt-2">
            <?php foreach ($orderStatuses as $idx => $st): ?>
                <span class="se-status-chip"><?= esc($st['label']) ?></span>
                <?php if ($idx < count($orderStatuses) - 1): ?>
                    <span class="text-muted small">&rarr;</span>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
