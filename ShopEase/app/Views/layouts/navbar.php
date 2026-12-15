<?php
$activeNav   = $activeNav ?? 'beranda';
$keyword     = $keyword ?? '';
$cartCount   = (int) ($cartCount ?? 0);
$currentUser = $currentUser ?? null;

$dashboardUrl   = site_url('login');
$dashboardLabel = 'Akun Saya';
if ($currentUser !== null) {
    if ($currentUser['role'] === 'admin') {
        $dashboardUrl   = site_url('admin');
        $dashboardLabel = 'Dashboard Admin';
    } elseif ($currentUser['role'] === 'operator') {
        $dashboardUrl   = site_url('operator');
        $dashboardLabel = 'Dashboard Operator';
    } else {
        $dashboardUrl   = site_url('akun');
        $dashboardLabel = 'Profil Saya';
    }
}
?>
<!-- CozaStore Slim Dark Topbar -->
<div class="se-topbar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center">
        <span>Gratis ongkos kirim reguler untuk pesanan di atas <strong>Rp 500.000</strong></span>
        <div class="d-flex align-items-center">
            <a href="<?= site_url('/') ?>#cara-belanja" class="se-topbar-link">Bantuan &amp; Alur</a>
            <a href="<?= esc($dashboardUrl) ?>" class="se-topbar-link"><?= esc($dashboardLabel) ?></a>
            <span class="se-topbar-link">IDR (Rp)</span>
        </div>
    </div>
</div>

<!-- CozaStore Minimalist Sticky Header -->
<header class="sticky-top se-navbar">
    <nav class="navbar navbar-expand-lg py-3" aria-label="Navigasi utama ShopEase">
        <div class="container">
            <a class="coza-logo me-4" href="<?= site_url('/') ?>">
                <span class="fw-bold">SHOP</span><span class="coza-logo-thin">EASE</span>
            </a>

            <div class="d-flex align-items-center gap-1 d-lg-none ms-auto me-2">
                <button type="button" class="coza-icon-btn" data-open-search aria-label="Cari produk">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                <a href="<?= site_url('keranjang') ?>" class="coza-icon-btn" aria-label="Keranjang belanja">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="coza-noti-badge"><?= esc($cartCount) ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#shopeaseNavbar" aria-controls="shopeaseNavbar" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="shopeaseNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link se-nav-link <?= $activeNav === 'beranda' ? 'active' : '' ?>" href="<?= site_url('/') ?>">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link se-nav-link <?= $activeNav === 'katalog' ? 'active' : '' ?>" href="<?= site_url('katalog') ?>">Katalog</a>
                    </li>
                    <?php if ($currentUser !== null && $currentUser['role'] === 'customer'): ?>
                        <li class="nav-item">
                            <a class="nav-link se-nav-link <?= $activeNav === 'pesanan' ? 'active' : '' ?>" href="<?= site_url('pesanan') ?>">Pesanan</a>
                        </li>
                    <?php endif; ?>
                    <?php if ($currentUser !== null && in_array($currentUser['role'], ['admin', 'operator'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link se-nav-link <?= $activeNav === 'admin_products' ? 'active' : '' ?>" href="<?= site_url('admin/products') ?>">Produk</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link se-nav-link <?= $activeNav === 'admin_orders' ? 'active' : '' ?>" href="<?= site_url('admin/orders') ?>">Pesanan</a>
                        </li>
                        <?php if ($currentUser['role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link se-nav-link <?= $activeNav === 'admin_reports' ? 'active' : '' ?>" href="<?= site_url('admin/reports') ?>">Laporan</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 mt-lg-0">
                    <!-- Desktop Search Modal Trigger -->
                    <button type="button" class="coza-icon-btn d-none d-lg-inline-flex" data-open-search aria-label="Cari produk" title="Cari produk">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>

                    <!-- Desktop Cart Icon -->
                    <a href="<?= site_url('keranjang') ?>" class="coza-icon-btn d-none d-lg-inline-flex me-1" aria-label="Keranjang belanja" title="Keranjang">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="coza-noti-badge"><?= esc($cartCount) ?></span>
                        <?php endif; ?>
                    </a>

                    <?php if ($currentUser !== null): ?>
                        <a href="<?= esc($dashboardUrl) ?>" class="btn btn-se-outline btn-sm d-inline-flex align-items-center gap-2 <?= in_array($activeNav, ['admin', 'operator', 'akun'], true) ? 'active' : '' ?>">
                            <span><?= esc($dashboardLabel) ?></span>
                            <span class="badge rounded-pill text-bg-dark text-uppercase" style="font-size: 10px;"><?= esc($currentUser['role']) ?></span>
                        </a>
                        <form action="<?= site_url('logout') ?>" method="post" class="d-inline m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Logout</button>
                        </form>
                    <?php else: ?>
                        <a href="<?= site_url('login') ?>" class="btn btn-se-outline btn-sm <?= $activeNav === 'login' ? 'active' : '' ?>">Login</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-se-primary btn-sm <?= $activeNav === 'register' ? 'active' : '' ?>">Registrasi</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>

<!-- CozaStore Full-Screen Search Overlay -->
<div id="coza-search-modal" class="coza-search-modal" role="dialog" aria-modal="true" aria-label="Pencarian produk ShopEase">
    <div class="coza-search-box">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn btn-link text-dark text-decoration-none fs-3 p-0" data-close-search aria-label="Tutup pencarian">&times;</button>
        </div>
        <form action="<?= site_url('katalog') ?>" method="get" class="coza-search-form">
            <input type="search" name="q" value="<?= esc($keyword) ?>" placeholder="Cari produk, kategori, atau koleksi..." aria-label="Kata kunci pencarian">
            <button type="submit" class="coza-icon-btn" aria-label="Jalankan pencarian">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </button>
        </form>
        <p class="small text-muted mt-3 mb-0">Tekan Enter untuk mencari di katalog aktif ShopEase, atau tekan ESC untuk menutup.</p>
    </div>
</div>
