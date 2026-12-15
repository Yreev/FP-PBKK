<?php

use App\Models\ProductModel;

$account      = $account ?? [];
$addresses    = $addresses ?? [];
$recentOrders = $recentOrders ?? [];
$statusLabels = $statusLabels ?? [];
?>
<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge text-bg-success-subtle text-success border border-success-subtle mb-2">
                    Akun Terautentikasi · <?= esc(strtoupper($account['role'] ?? 'customer')) ?>
                </span>
                <h1 class="h2 fw-bold mb-1">Profil &amp; Buku Alamat</h1>
                <p class="text-muted mb-0">Kelola informasi akun, alamat pengiriman tersimpan, dan pantau transaksi terbaru.</p>
            </div>
            <div class="d-flex gap-2">
                <?php if (($account['role'] ?? '') === 'customer'): ?>
                    <a href="<?= site_url('pesanan') ?>" class="btn btn-se-primary">Pesanan Saya</a>
                <?php endif; ?>
                <a href="<?= site_url('katalog') ?>" class="btn btn-se-outline">Buka Katalog</a>
            </div>
        </div>

        <div class="row g-4">
            <!-- Info Profil -->
            <div class="col-lg-5">
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Informasi Pengguna</h2>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-4 text-muted">Nama</dt>
                            <dd class="col-8 fw-semibold"><?= esc($account['name'] ?? '-') ?></dd>

                            <dt class="col-4 text-muted">Email</dt>
                            <dd class="col-8"><?= esc($account['email'] ?? '-') ?></dd>

                            <dt class="col-4 text-muted">Role</dt>
                            <dd class="col-8"><span class="badge text-bg-success text-uppercase"><?= esc($account['role'] ?? '-') ?></span></dd>

                            <dt class="col-4 text-muted">Telepon</dt>
                            <dd class="col-8"><?= esc($account['phone'] ?: '-') ?></dd>

                            <dt class="col-4 text-muted">Alamat Profil</dt>
                            <dd class="col-8"><?= esc($account['address'] ?: '-') ?></dd>

                            <dt class="col-4 text-muted">Terdaftar</dt>
                            <dd class="col-8 mb-0"><?= esc($account['created_at'] ?: '-') ?></dd>
                        </dl>
                    </div>
                </div>

                <?php if (($account['role'] ?? '') === 'customer'): ?>
                    <div class="card border rounded-4 shadow-sm">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h2 class="h6 fw-bold mb-0">Pesanan Terbaru</h2>
                            <a href="<?= site_url('pesanan') ?>" class="small text-decoration-none">Lihat Semua</a>
                        </div>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentOrders as $ord): ?>
                                <?php $oMeta = $statusLabels[$ord['order_status']] ?? ['label' => $ord['order_status'], 'badge' => 'text-bg-secondary']; ?>
                                <a href="<?= site_url('pesanan/' . $ord['order_number']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold small"><code><?= esc($ord['order_number']) ?></code></div>
                                        <div class="small text-muted"><?= esc(ProductModel::formatRupiah($ord['total'])) ?></div>
                                    </div>
                                    <span class="badge <?= esc($oMeta['badge']) ?>"><?= esc($oMeta['label']) ?></span>
                                </a>
                            <?php endforeach; ?>
                            <?php if (empty($recentOrders)): ?>
                                <div class="p-3 text-muted small text-center">Belum ada riwayat pesanan.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Buku Alamat Pengiriman -->
            <div class="col-lg-7">
                <div class="card border rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h2 class="h6 fw-bold mb-0">Buku Alamat Pengiriman (<?= esc(count($addresses)) ?>)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($addresses)): ?>
                            <p class="small text-muted mb-3">Belum ada alamat tersimpan. Tambahkan alamat pengiriman di bawah agar checkout lebih cepat.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2 mb-4">
                                <?php foreach ($addresses as $addr): ?>
                                    <div class="border rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-semibold small">
                                                <?= esc($addr['label']) ?> · <?= esc($addr['recipient_name']) ?> (<?= esc($addr['phone']) ?>)
                                                <?php if ((int) $addr['is_default'] === 1): ?>
                                                    <span class="badge text-bg-success ms-1">Alamat Utama</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="small text-muted">
                                                <?= esc($addr['address']) ?>, <?= esc($addr['city']) ?>, <?= esc($addr['province']) ?> <?= esc($addr['postal_code']) ?>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <?php if ((int) $addr['is_default'] !== 1): ?>
                                                <form action="<?= site_url('akun/alamat/' . $addr['id_address'] . '/utama') ?>" method="post">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-outline-success btn-sm">Set Utama</button>
                                                </form>
                                            <?php endif; ?>
                                            <form action="<?= site_url('akun/alamat/' . $addr['id_address'] . '/hapus') ?>" method="post" data-confirm="Hapus alamat ini?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <h3 class="h6 fw-bold mb-3 pt-2 border-top">Tambah Alamat Baru</h3>
                        <form action="<?= site_url('akun/alamat') ?>" method="post" class="row g-2">
                            <?= csrf_field() ?>
                            <div class="col-md-4">
                                <label for="addr-label" class="form-label small">Label *</label>
                                <input id="addr-label" type="text" name="label" class="form-control form-control-sm" value="<?= esc(old('label', 'Rumah')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="addr-recipient" class="form-label small">Penerima *</label>
                                <input id="addr-recipient" type="text" name="recipient_name" class="form-control form-control-sm" value="<?= esc(old('recipient_name', $account['name'] ?? '')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="addr-phone" class="form-label small">Telepon *</label>
                                <input id="addr-phone" type="text" name="phone" class="form-control form-control-sm" value="<?= esc(old('phone', $account['phone'] ?? '')) ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="addr-street" class="form-label small">Alamat Lengkap *</label>
                                <textarea id="addr-street" name="address" rows="2" class="form-control form-control-sm" required><?= esc(old('address')) ?></textarea>
                            </div>
                            <div class="col-md-4">
                                <label for="addr-city" class="form-label small">Kota *</label>
                                <input id="addr-city" type="text" name="city" class="form-control form-control-sm" value="<?= esc(old('city')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="addr-prov" class="form-label small">Provinsi *</label>
                                <input id="addr-prov" type="text" name="province" class="form-control form-control-sm" value="<?= esc(old('province')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label for="addr-zip" class="form-label small">Kode Pos *</label>
                                <input id="addr-zip" type="text" name="postal_code" class="form-control form-control-sm" value="<?= esc(old('postal_code')) ?>" required>
                            </div>
                            <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                <div class="form-check">
                                    <input id="addr-default" type="checkbox" name="is_default" value="1" class="form-check-input">
                                    <label for="addr-default" class="form-check-label small">Jadikan alamat utama</label>
                                </div>
                                <button type="submit" class="btn btn-se-primary btn-sm">Simpan Alamat</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
