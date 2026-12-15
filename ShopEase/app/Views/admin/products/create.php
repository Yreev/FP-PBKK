<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 820px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Tambah Produk Baru</h1>
                <p class="text-muted small mb-0">Lengkapi informasi produk dan unggah gambar katalog ShopEase.</p>
            </div>
            <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
        </div>

        <div class="card border rounded-4 shadow-sm overflow-hidden">
            <div class="card-header bg-dark text-white py-3 px-4">
                <h2 class="h6 mb-0 fw-semibold">Formulir Tambah Produk</h2>
            </div>
            <div class="card-body p-4">
                <?php if ($errors = session()->getFlashdata('errors')): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ((array) $errors as $error): ?>
                                <li><?= esc($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="<?= site_url('admin/products/store') ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="product-name" class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input id="product-name" type="text" name="name" class="form-control"
                            value="<?= esc(old('name')) ?>" minlength="3" maxlength="150" required>
                    </div>

                    <div class="mb-3">
                        <label for="product-category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select id="product-category" name="id_category" class="form-select" required>
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category['id_category']) ?>"
                                    <?= (string) old('id_category') === (string) $category['id_category'] ? 'selected' : '' ?>>
                                    <?= esc($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="product-description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="product-description" name="description" class="form-control"
                            rows="4" placeholder="Jelaskan spesifikasi dan keunggulan produk..."><?= esc(old('description')) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="product-price" class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                            <input id="product-price" type="number" name="price" class="form-control"
                                min="0" step="0.01" value="<?= esc(old('price')) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="product-stock" class="form-label fw-semibold">Stok <span class="text-danger">*</span></label>
                            <input id="product-stock" type="number" name="stock" class="form-control"
                                min="0" value="<?= esc(old('stock', '0')) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="product-status" class="form-label fw-semibold">Status Produk</label>
                        <select id="product-status" name="status" class="form-select">
                            <option value="tersedia" <?= old('status', 'tersedia') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="tidak_tersedia" <?= old('status') === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="product-images" class="form-label fw-semibold">Gambar Produk</label>
                        <input id="product-images" type="file" name="images[]" class="form-control"
                            accept="image/jpeg,image/png,image/webp" multiple data-preview-target="#image-preview-grid" data-mark-primary="1">
                        <small class="text-muted d-block mt-1">
                            Format JPG, PNG, WEBP. Maksimal 2 MB per gambar (maks. 5 file). Gambar pertama otomatis menjadi gambar utama.
                        </small>
                        <div id="image-preview-grid" class="row g-2 mt-2 d-none" aria-live="polite"></div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary">Simpan Produk</button>
                        <a href="<?= site_url('admin/products') ?>" class="btn btn-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
