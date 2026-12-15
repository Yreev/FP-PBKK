<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5 bg-light">
    <div class="container py-3">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="bg-white border p-4 p-md-5 shadow-sm">
                    <div class="text-center mb-4">
                        <span class="coza-logo justify-content-center mb-2">
                            <span class="fw-bold">SHOP</span><span class="coza-logo-thin">EASE</span>
                        </span>
                        <h1 class="h4 fw-bold text-uppercase mb-1">Registrasi Akun Baru</h1>
                        <p class="small text-muted mb-0">Buat akun pelanggan untuk berbelanja dan melacak pesanan Anda.</p>
                    </div>

                    <?php if (isset($validation)): ?>
                        <div class="alert alert-danger small" role="alert">
                            <?= $validation->listErrors() ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('register') ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="reg-name" class="form-label fw-semibold small text-uppercase text-muted">Nama Lengkap</label>
                            <input id="reg-name" type="text" name="name" class="form-control"
                                   value="<?= esc(set_value('name', old('name') ?? '')) ?>"
                                   placeholder="Masukkan nama lengkap" required>
                        </div>

                        <div class="mb-3">
                            <label for="reg-email" class="form-label fw-semibold small text-uppercase text-muted">Email</label>
                            <input id="reg-email" type="email" name="email" class="form-control"
                                   value="<?= esc(set_value('email', old('email') ?? '')) ?>"
                                   placeholder="nama@email.com" required>
                        </div>

                        <div class="mb-3">
                            <label for="reg-phone" class="form-label fw-semibold small text-uppercase text-muted">Nomor Telepon</label>
                            <input id="reg-phone" type="text" name="phone" class="form-control"
                                   value="<?= esc(set_value('phone', old('phone') ?? '')) ?>"
                                   placeholder="08xxxxxxxxxx">
                        </div>

                        <div class="mb-3">
                            <label for="reg-address" class="form-label fw-semibold small text-uppercase text-muted">Alamat</label>
                            <textarea id="reg-address" name="address" class="form-control"
                                      rows="2" placeholder="Masukkan alamat pengiriman"><?= esc(set_value('address', old('address') ?? '')) ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="reg-password" class="form-label fw-semibold small text-uppercase text-muted">Password</label>
                            <input id="reg-password" type="password" name="password" class="form-control"
                                   placeholder="Minimal 8 karakter" required>
                        </div>

                        <div class="mb-4">
                            <label for="reg-password-confirm" class="form-label fw-semibold small text-uppercase text-muted">Konfirmasi Password</label>
                            <input id="reg-password-confirm" type="password" name="password_confirm"
                                   class="form-control"
                                   placeholder="Ulangi password" required>
                        </div>

                        <button type="submit" class="btn btn-se-dark w-100">
                            Daftar Sekarang
                        </button>
                    </form>

                    <hr class="my-4">
                    <p class="text-center small text-muted mb-0">
                        Sudah memiliki akun?
                        <a href="<?= site_url('login') ?>" class="fw-semibold text-decoration-none" style="color: var(--coza-accent);">Login di sini</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
