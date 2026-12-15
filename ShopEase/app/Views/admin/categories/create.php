<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 720px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Tambah Kategori Baru</h1>
                <p class="text-muted small mb-0">Buat kategori baru untuk mengelompokkan katalog produk ShopEase.</p>
            </div>
            <a href="<?= site_url('admin/categories') ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
        </div>

        <div class="card border rounded-4 shadow-sm overflow-hidden">
            <div class="card-header bg-dark text-white py-3 px-4">
                <h2 class="h6 mb-0 fw-semibold">Formulir Tambah Kategori</h2>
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

                <form method="POST" action="<?= site_url('admin/categories/store') ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="category-name" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                        <input id="category-name" type="text" name="name" class="form-control"
                            value="<?= esc(old('name')) ?>" minlength="3" maxlength="100" required>
                    </div>

                    <div class="mb-4">
                        <label for="category-description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="category-description" name="description" class="form-control"
                            rows="4" placeholder="Deskripsi singkat kategori..."><?= esc(old('description')) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary">Simpan Kategori</button>
                        <a href="<?= site_url('admin/categories') ?>" class="btn btn-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
