<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container" style="max-width: 720px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Edit Kategori</h1>
                <p class="text-muted small mb-0">Perbarui nama atau deskripsi kategori produk.</p>
            </div>
            <a href="<?= site_url('admin/categories') ?>" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
        </div>

        <div class="card border rounded-4 shadow-sm overflow-hidden">
            <div class="card-header bg-warning-subtle text-dark py-3 px-4 border-bottom">
                <h2 class="h6 mb-0 fw-semibold">Edit Kategori #<?= esc($category['id_category']) ?></h2>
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

                <form method="POST" action="<?= site_url('admin/categories/update/' . $category['id_category']) ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="edit-category-name" class="form-label fw-semibold">Nama Kategori <span class="text-danger">*</span></label>
                        <input id="edit-category-name" type="text" name="name" class="form-control"
                            value="<?= esc(old('name', $category['name'])) ?>" minlength="3" maxlength="100" required>
                    </div>

                    <div class="mb-4">
                        <label for="edit-category-description" class="form-label fw-semibold">Deskripsi</label>
                        <textarea id="edit-category-description" name="description" class="form-control"
                            rows="4"><?= esc(old('description', $category['description'] ?? '')) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-se-primary">Update Kategori</button>
                        <a href="<?= site_url('admin/categories') ?>" class="btn btn-secondary">Kembali</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
