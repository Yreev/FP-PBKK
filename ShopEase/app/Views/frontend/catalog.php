<?php
use App\Models\ProductModel;
/** @var list<array<string, mixed>> $categories */
/** @var list<array<string, mixed>> $products */
/** @var array<string, mixed>|null $activeCategory */
/** @var string $selectedCategory */
/** @var string $keyword */
/** @var string $sort */
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<!-- CozaStore Editorial Page Header -->
<section class="coza-page-hero" style="background-image: url('<?= ProductModel::assetUrl('assets/img/coza/bg-01.jpg') ?>');">
    <div class="container">
        <h1 class="mb-2"><?= $activeCategory !== null ? esc($activeCategory['name']) : 'Katalog Produk ShopEase' ?></h1>
        <p class="text-white-50 small mb-0">
            <?= $activeCategory !== null ? esc($activeCategory['description']) : 'Koleksi pilihan terbaik dengan ketersediaan stok terbaru.' ?>
        </p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Category Underline Bar + Filter Controls -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div class="d-flex flex-wrap align-items-center">
                <a href="<?= site_url('katalog') ?>" class="se-filter-pill text-decoration-none <?= $selectedCategory === '' ? 'active' : '' ?>">
                    Semua Produk
                </a>
                <?php foreach ($categories as $category): ?>
                    <a href="<?= site_url('kategori/' . $category['slug']) ?>"
                        class="se-filter-pill text-decoration-none <?= $selectedCategory === $category['slug'] ? 'active' : '' ?>">
                        <?= esc($category['name']) ?> (<?= esc($category['product_count']) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
            <span class="small text-muted">Menampilkan <?= esc(count($products)) ?> produk aktif</span>
        </div>

        <form action="<?= site_url('katalog') ?>" method="get" class="bg-light border p-3 p-md-4 mb-5">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="catalog-q" class="form-label small text-uppercase fw-semibold text-muted">Kata Kunci</label>
                    <input id="catalog-q" type="search" name="q" value="<?= esc($keyword) ?>" class="form-control bg-white" placeholder="Cari nama produk atau deskripsi...">
                </div>
                <div class="col-md-3">
                    <label for="catalog-cat" class="form-label small text-uppercase fw-semibold text-muted">Kategori</label>
                    <select id="catalog-cat" name="kategori" class="form-select bg-white">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= esc($category['slug']) ?>" <?= $selectedCategory === $category['slug'] ? 'selected' : '' ?>>
                                <?= esc($category['name']) ?> (<?= esc($category['product_count']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="catalog-sort" class="form-label small text-uppercase fw-semibold text-muted">Urutkan</label>
                    <select id="catalog-sort" name="sort" class="form-select bg-white">
                        <option value="" <?= $sort === '' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="terlaris" <?= $sort === 'terlaris' ? 'selected' : '' ?>>Terlaris</option>
                        <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>>Termurah</option>
                        <option value="termahal" <?= $sort === 'termahal' ? 'selected' : '' ?>>Termahal</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-se-dark">Terapkan</button>
                </div>
            </div>
        </form>

        <?php if (empty($products)): ?>
            <div class="border p-5 text-center bg-light">
                <h2 class="h5 fw-bold mb-2">Produk Tidak Ditemukan</h2>
                <p class="text-muted small mb-3">Tidak ada produk aktif yang cocok dengan pencarian atau kategori yang dipilih.</p>
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-outline btn-sm">Reset Filter</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                <?php foreach ($products as $product): ?>
                    <?= view('frontend/_partials/product_card', ['product' => $product]) ?>
                <?php endforeach; ?>
            </div>

            <?php if (isset($pager) && $pager->getPageCount('catalog') > 1): ?>
                <div class="mt-5 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">
                        Halaman <?= esc($pager->getCurrentPage('catalog')) ?> dari <?= esc($pager->getPageCount('catalog')) ?>
                    </span>
                    <?= $pager->links('catalog', 'bootstrap_full') ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
