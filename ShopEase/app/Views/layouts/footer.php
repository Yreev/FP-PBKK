<footer class="se-footer pt-5 pb-4 mt-5">
    <div class="container py-4">
        <div class="row g-4 pb-5">
            <div class="col-sm-6 col-lg-3">
                <h6>Kategori</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= site_url('kategori/elektronik') ?>">Elektronik</a></li>
                    <li><a href="<?= site_url('kategori/fashion') ?>">Fashion</a></li>
                    <li><a href="<?= site_url('kategori/rumah-kantor') ?>">Rumah &amp; Kantor</a></li>
                    <li><a href="<?= site_url('kategori/olahraga') ?>">Olahraga &amp; Kesehatan</a></li>
                    <li><a href="<?= site_url('kategori/kuliner-kopi') ?>">Kuliner &amp; Kopi</a></li>
                </ul>
            </div>

            <div class="col-sm-6 col-lg-3">
                <h6>Bantuan &amp; Akun</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="<?= site_url('katalog') ?>">Jelajahi Katalog</a></li>
                    <li><a href="<?= site_url('keranjang') ?>">Keranjang Belanja</a></li>
                    <li><a href="<?= site_url('pesanan') ?>">Lacak Pesanan</a></li>
                    <li><a href="<?= site_url('login') ?>">Masuk / Registrasi</a></li>
                </ul>
            </div>

            <div class="col-sm-6 col-lg-3">
                <h6>Hubungi Kami</h6>
                <p class="mb-3" style="line-height: 1.8;">
                    Ada pertanyaan mengenai pesanan atau ketersediaan stok? Layanan operasional kami siap membantu Senin – Sabtu, 08.00 – 17.00 WIB.
                </p>
                <p class="mb-0 text-white-50">
                    Pembayaran: Transfer Bank Manual &amp; QRIS<br>
                    Mata Uang: Rupiah (IDR)
                </p>
            </div>

            <div class="col-sm-6 col-lg-3">
                <h6>Pencarian Cepat</h6>
                <form action="<?= site_url('katalog') ?>" method="get">
                    <div class="mb-3">
                        <label for="footer-search" class="visually-hidden">Cari koleksi</label>
                        <input id="footer-search" type="search" name="q" class="coza-footer-input" placeholder="Cari produk pilihan...">
                    </div>
                    <button type="submit" class="btn btn-se-primary btn-sm px-4 text-uppercase">Cari Sekarang</button>
                </form>
            </div>
        </div>

        <div class="pt-4 border-top border-secondary border-opacity-25 text-center small">
            <p class="mb-0">
                &copy; <?= date('Y') ?> <strong class="text-white">SHOP EASE</strong> · Full E-Commerce CodeIgniter 4 · Terinspirasi Desain Editorial CozaStore
            </p>
        </div>
    </div>
</footer>
