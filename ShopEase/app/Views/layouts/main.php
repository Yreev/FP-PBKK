<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle ?? 'ShopEase — Online Store') ?></title>
    <meta name="description" content="ShopEase adalah aplikasi toko online berbasis CodeIgniter 4 untuk menjelajahi katalog produk terpusat, mengelola keranjang, checkout aman, dan memantau pengiriman.">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/shopease.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">
    <?= $this->include('layouts/navbar') ?>

    <?php if (empty($hideLayoutAlerts) && (session()->getFlashdata('success') || session()->getFlashdata('error'))): ?>
        <div class="container mt-3">
            <?php if ($success = session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show mb-0" role="alert">
                    <?= esc($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
            <?php if ($error = session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-0" role="alert">
                    <?= esc($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <main class="flex-grow-1">
        <?= $this->renderSection('content') ?>
    </main>

    <?= $this->include('layouts/footer') ?>

    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/js/shopease.js') ?>"></script>
</body>
</html>
