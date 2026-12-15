<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle ?? 'ShopEase — Online Store') ?></title>
    <meta name="description" content="ShopEase — Toko online modern dengan koleksi pilihan terbaik, pengiriman cepat, dan pelacakan pesanan transparan.">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= \App\Models\ProductModel::assetUrl('assets/css/shopease.css') ?>">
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

    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= \App\Models\ProductModel::assetUrl('assets/js/shopease.js') ?>"></script>
</body>
</html>
