<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$filters       = $filters ?? ['q' => '', 'category' => 0, 'status' => '', 'stock_filter' => ''];
$stats         = $stats ?? ['total_products' => 0, 'total_categories' => 0, 'available_products' => 0, 'unavailable_products' => 0, 'low_stock_products' => 0, 'out_of_stock_products' => 0];
$primaryImages = $primaryImages ?? [];
$lowStockLimit = (int) ($lowStockLimit ?? 5);
?>
<section class="py-4 py-lg-5">
    <div class="container">
        <!-- Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-success-subtle text-success border border-success-subtle mb-2">
                    Modul Product Management · <?= esc(strtoupper($currentUser['role'] ?? 'STAFF')) ?>
                </span>
                <h1 class="h3 fw-bold mb-1">Product Management</h1>
                <p class="text-muted mb-0">Kelola katalog produk, stok inventaris, dan gambar produk ShopEase.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= site_url('admin/categories') ?>" class="btn btn-outline-secondary">
                    Kelola Kategori
                </a>
                <a href="<?= site_url('admin/products/create') ?>" class="btn btn-se-primary">
                    + Tambah Produk
                </a>
            </div>
        </div>

        <!-- Flash Alerts -->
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

        <!-- Tugas 4: Dashboard Product Stats -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Total Produk</div>
                        <div class="h4 fw-bold mb-0" data-stat="total-products"><?= esc($stats['total_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Total Kategori</div>
                        <div class="h4 fw-bold text-primary mb-0" data-stat="total-categories"><?= esc($stats['total_categories']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Produk Tersedia</div>
                        <div class="h4 fw-bold text-success mb-0" data-stat="available-products"><?= esc($stats['available_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Tidak Tersedia</div>
                        <div class="h4 fw-bold text-secondary mb-0" data-stat="unavailable-products"><?= esc($stats['unavailable_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Stok Rendah (&le;<?= esc($lowStockLimit) ?>)</div>
                        <div class="h4 fw-bold text-warning mb-0" data-stat="low-stock-products"><?= esc($stats['low_stock_products']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <div class="card border rounded-4 h-100 shadow-sm">
                    <div class="card-body py-3">
                        <div class="small text-muted mb-1">Stok Habis (0)</div>
                        <div class="h4 fw-bold text-danger mb-0" data-stat="out-of-stock-products"><?= esc($stats['out_of_stock_products']) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tugas 1 & 3: Search, Category Filter & Inventory Tabs -->
        <div class="card border rounded-4 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="<?= site_url('admin/products') ?>" class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="filter-q" class="form-label small text-muted mb-1">Cari Nama Produk</label>
                        <input id="filter-q" type="search" name="q" value="<?= esc($filters['q']) ?>"
                            class="form-control form-control-sm" placeholder="Contoh: Sepatu, Headphone...">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="filter-category" class="form-label small text-muted mb-1">Filter Kategori</label>
                        <select id="filter-category" name="category" class="form-select form-select-sm">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category['id_category']) ?>"
                                    <?= (int) $filters['category'] === (int) $category['id_category'] ? 'selected' : '' ?>>
                                    <?= esc($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label for="filter-status" class="form-label small text-muted mb-1">Status</label>
                        <select id="filter-status" name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="tersedia" <?= $filters['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="tidak_tersedia" <?= $filters['status'] === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <?php if ($filters['stock_filter'] !== ''): ?>
                            <input type="hidden" name="stock_filter" value="<?= esc($filters['stock_filter']) ?>">
                        <?php endif; ?>
                        <button type="submit" class="btn btn-se-primary btn-sm flex-grow-1">Terapkan Filter</button>
                        <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                    </div>
                </form>

                <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                    <a href="<?= site_url('admin/products') ?>"
                        class="btn btn-sm <?= $filters['stock_filter'] === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">
                        Semua Produk (<?= esc($stats['total_products']) ?>)
                    </a>
                    <a href="<?= site_url('admin/products?stock_filter=low') ?>"
                        class="btn btn-sm <?= $filters['stock_filter'] === 'low' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?>">
                        Stok Rendah &le;<?= esc($lowStockLimit) ?> (<?= esc($stats['low_stock_products']) ?>)
                    </a>
                    <a href="<?= site_url('admin/products?stock_filter=out') ?>"
                        class="btn btn-sm <?= $filters['stock_filter'] === 'out' ? 'btn-danger' : 'btn-outline-danger' ?>">
                        Stok Habis (<?= esc($stats['out_of_stock_products']) ?>)
                    </a>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card border rounded-4 shadow-sm">
            <div class="card-body table-responsive p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width: 60px;">No.</th>
                            <th style="width: 72px;">Gambar</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th style="min-width: 170px;">Stok (Quick Update)</th>
                            <th>Status</th>
                            <th class="text-end pe-3" style="width: 165px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $currentPage = $pager->getCurrentPage('products');
                        $perPageVal  = $pager->getPerPage('products');
                        $rowOffset   = ($currentPage - 1) * $perPageVal;
                        ?>
                        <?php foreach ($products as $i => $product): ?>
                            <?php
                            $pid   = (int) $product['id_product'];
                            $stock = (int) $product['stock'];
                            $thumb = $primaryImages[$pid] ?? null;
                            ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $rowOffset + $i + 1 ?></td>
                                <td>
                                    <?php if ($thumb !== null): ?>
                                        <img src="<?= base_url('uploads/products/' . rawurlencode($thumb)) ?>"
                                            alt="<?= esc($product['name']) ?>"
                                            class="rounded-3 border object-fit-cover"
                                            style="width: 48px; height: 48px;">
                                    <?php else: ?>
                                        <div class="rounded-3 border bg-light d-flex align-items-center justify-content-center text-muted small"
                                            style="width: 48px; height: 48px;" title="Belum ada gambar">
                                            Img
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($product['name']) ?></div>
                                    <div class="small text-muted"><?= esc($product['slug']) ?></div>
                                </td>
                                <td>
                                    <span class="badge text-bg-light border text-dark"><?= esc($product['category_name']) ?></span>
                                </td>
                                <td class="fw-semibold text-nowrap">
                                    Rp <?= number_format((float) $product['price'], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <form method="POST" action="<?= site_url('admin/products/stock/' . $pid) ?>"
                                        class="d-flex align-items-center gap-1">
                                        <?= csrf_field() ?>
                                        <input type="number" name="stock" min="0" value="<?= esc($stock) ?>"
                                            class="form-control form-control-sm" style="width: 74px;"
                                            aria-label="Stok <?= esc($product['name']) ?>">
                                        <button type="submit" class="btn btn-outline-primary btn-sm" title="Simpan stok">
                                            Update
                                        </button>
                                    </form>
                                    <?php if ($stock === 0): ?>
                                        <span class="badge text-bg-danger mt-1">Stok Habis</span>
                                    <?php elseif ($stock <= $lowStockLimit): ?>
                                        <span class="badge text-bg-warning mt-1">Stok Rendah</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($product['status'] === 'tersedia'): ?>
                                        <span class="badge bg-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Tidak Tersedia</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <a href="<?= site_url('admin/products/edit/' . $pid) ?>"
                                        class="btn btn-warning btn-sm">Edit</a>
                                    <form method="POST"
                                        action="<?= site_url('admin/products/delete/' . $pid) ?>"
                                        class="d-inline"
                                        data-confirm="Hapus produk ini beserta seluruh gambarnya?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    Belum ada data produk yang sesuai dengan filter.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pager->getPageCount('products') > 1): ?>
                <div class="card-footer bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">
                        Halaman <?= esc($pager->getCurrentPage('products')) ?> dari <?= esc($pager->getPageCount('products')) ?>
                        (Total <?= esc($pager->getTotal('products')) ?> produk cocok)
                    </span>
                    <?= $pager->links('products', 'bootstrap_full') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
