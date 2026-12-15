<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="py-5 bg-light">
    <div class="container py-3">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="bg-white border p-4 p-md-5 shadow-sm">
                    <div class="text-center mb-4">
                        <span class="coza-logo justify-content-center mb-2">
                            <span class="fw-bold">SHOP</span><span class="coza-logo-thin">EASE</span>
                        </span>
                        <h1 class="h4 fw-bold text-uppercase mb-1">Login Pengguna</h1>
                        <p class="small text-muted mb-0">Masuk ke akun Customer, Operator, atau Administrator Anda.</p>
                    </div>

                    <?php if ($success = session()->getFlashdata('success')): ?>
                        <div class="alert alert-success small" role="alert">
                            <?= esc($success) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error = session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger small" role="alert">
                            <?= esc($error) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($validation)): ?>
                        <div class="alert alert-danger small" role="alert">
                            <?= $validation->listErrors() ?>
                        </div>
                    <?php endif; ?>

                    <form action="<?= site_url('login') ?>" method="post">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="login-email" class="form-label fw-semibold small text-uppercase text-muted">Email</label>
                            <input id="login-email" type="email" name="email" class="form-control"
                                   value="<?= esc(set_value('email', old('email') ?? '')) ?>"
                                   placeholder="nama@email.com" required>
                        </div>

                        <div class="mb-4">
                            <label for="login-password" class="form-label fw-semibold small text-uppercase text-muted">Password</label>
                            <input id="login-password" type="password" name="password"
                                   class="form-control"
                                   placeholder="Masukkan password" required>
                        </div>

                        <button type="submit" class="btn btn-se-dark w-100">
                            Login
                        </button>
                    </form>

                    <hr class="my-4">
                    <p class="text-center small text-muted mb-0">
                        Belum memiliki akun?
                        <a href="<?= site_url('register') ?>" class="fw-semibold text-decoration-none" style="color: var(--coza-accent);">Registrasi</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
