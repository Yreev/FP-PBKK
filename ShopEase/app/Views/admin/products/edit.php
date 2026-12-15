<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $images = $images ?? []; ?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 880px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Edit Produk</h1>
                <p class="text-muted small mb-0">Perbarui detail produk, kelola galeri gambar, dan tentukan gambar utama.</p>
            </div>
            <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
        </div>

        <?php if ($success = session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= esc($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= esc($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        <?php endif; ?>

        <div class="card border rounded-4 shadow-sm overflow-hidden mb-4">
            <div class="card-header bg-warning-subtle text-dark py-3 px-4 border-bottom">
                <h2 class="h6 mb-0 fw-semibold">Edit Informasi Produk #<?= esc($product['id_product']) ?></h2>
            </div>
            <div class="card-body p-4">
                <?php if ($errors = session()->getFlashdata('errors')): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ((array) $errors as $errorItem): ?>
                                <li><?= esc($errorItem) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data"
                    action="<?= site_url('admin/products/update/' . $product['id_product']) ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="edit-product-name" class="form-label fw-semibold">Nama Produk <span class="text-danger">*</span></label>
                        <input id="edit-product-name" type="text" name="name" class="form-control"
                            value="<?= esc(old('name', $product['name'])) ?>" minlength="3" maxlength="150" required>
                    </div>

                    <div class="mb-3">
                        <label for="edit-product-category" class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select id="edit-product-category" name="id_category" class="form-select" required>
                            <option value="">Pilih Kategori</option>
                            <?php $selectedCategory = (string) old('id_category', (string) $product['id_category']); ?>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category['id_category']) ?>"
                                    <?= $selectedCategory === (string) $category['id_category'] ? 'selected' : '' ?>>
                                    <?= esc($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit-product-description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="edit-product-description" name="description" class="form-control"
                            rows="4"><?= esc(old('description', $product['description'] ?? '')) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit-product-price" class="form-label fw-semibold">Harga (Rp) <span class="text-danger">*</span></label>
                            <input id="edit-product-price" type="number" name="price" class="form-control"
                                min="0" step="0.01" value="<?= esc(old('price', $product['price'])) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="edit-product-stock" class="form-label fw-semibold">Stok <span class="text-danger">*</span></label>
                            <input id="edit-product-stock" type="number" name="stock" class="form-control"
                                min="0" value="<?= esc(old('stock', $product['stock'])) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit-product-status" class="form-label fw-semibold">Status Produk</label>
                        <?php $selectedStatus = (string) old('status', $product['status']); ?>
                        <select id="edit-product-status" name="status" class="form-select">
                            <option value="tersedia" <?= $selectedStatus === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="tidak_tersedia" <?= $selectedStatus === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="edit-product-images" class="form-label fw-semibold">Tambah Gambar Baru</label>
                        <input id="edit-product-images" type="file" name="images[]" class="form-control"
                            accept="image/jpeg,image/png,image/webp" multiple data-preview-target="#edit-image-preview-grid">
                        <small class="text-muted d-block mt-1">
                            Format JPG, PNG, WEBP. Maksimal 2 MB per gambar (maks. 5 file per unggahan).
                        </small>
                        <div id="edit-image-preview-grid" class="row g-2 mt-2 d-none" aria-live="polite"></div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary">Update Produk</button>
                        <a href="<?= site_url('admin/products') ?>" class="btn btn-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tugas 2: Product Image Gallery -->
        <div class="card border rounded-4 shadow-sm">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Galeri Gambar Produk (<?= esc(count($images)) ?>)</h2>
                <span class="small text-muted">Pilih gambar utama atau hapus gambar tertentu</span>
            </div>
            <div class="card-body p-4">
                <?php if (empty($images)): ?>
                    <p class="text-muted mb-0">Belum ada gambar tersimpan untuk produk ini. Unggah gambar melalui formulir di atas.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($images as $image): ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <div class="card h-100 border <?= (int) $image['is_primary'] === 1 ? 'border-success border-2' : '' ?> rounded-3 overflow-hidden">
                                    <div class="position-relative">
                                        <img src="<?= base_url('uploads/products/' . rawurlencode($image['image'])) ?>"
                                            alt="<?= esc($product['name']) ?>"
                                            class="card-img-top object-fit-cover"
                                            style="height: 140px;">
                                        <?php if ((int) $image['is_primary'] === 1): ?>
                                            <span class="badge bg-success position-absolute top-0 start-0 m-2">Gambar Utama</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body p-2 d-flex flex-column gap-1">
                                        <?php if ((int) $image['is_primary'] !== 1): ?>
                                            <form method="POST"
                                                action="<?= site_url('admin/products/' . $product['id_product'] . '/images/' . $image['id_image'] . '/primary') ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-success btn-sm w-100">
                                                    Jadikan Utama
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST"
                                            action="<?= site_url('admin/products/' . $product['id_product'] . '/images/' . $image['id_image'] . '/delete') ?>"
                                            data-confirm="Hapus gambar ini secara permanen?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                                Hapus Gambar
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
