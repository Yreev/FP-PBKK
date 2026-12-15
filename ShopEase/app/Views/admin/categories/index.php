<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-4 py-lg-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-primary-subtle text-primary border border-primary-subtle mb-2">
                    Manajemen Kategori · <?= esc(strtoupper($currentUser['role'] ?? 'STAFF')) ?>
                </span>
                <h1 class="h3 fw-bold mb-1">Daftar Kategori Produk</h1>
                <p class="text-muted mb-0">Kelola kategori katalog produk ShopEase.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary">Kelola Produk</a>
                <a href="<?= site_url('admin/categories/create') ?>" class="btn btn-se-primary">+ Tambah Kategori</a>
            </div>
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

        <div class="card border rounded-4 shadow-sm">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 60px;">No.</th>
                            <th>Nama Kategori</th>
                            <th>Slug</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Jumlah Produk</th>
                            <th class="text-end pe-3" style="width: 165px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $i => $category): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= esc($category['name']) ?></td>
                                <td><code><?= esc($category['slug']) ?></code></td>
                                <td class="text-muted small"><?= esc($category['description'] ?: '-') ?></td>
                                <td class="text-center">
                                    <span class="badge text-bg-light border text-dark">
                                        <?= esc($category['product_count'] ?? 0) ?> produk
                                    </span>
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <a href="<?= site_url('admin/categories/edit/' . $category['id_category']) ?>"
                                        class="btn btn-warning btn-sm">Edit</a>
                                    <form method="POST"
                                        action="<?= site_url('admin/categories/delete/' . $category['id_category']) ?>"
                                        class="d-inline"
                                        data-confirm="Hapus kategori ini?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data kategori.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
