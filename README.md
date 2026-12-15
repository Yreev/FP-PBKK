# ShopEase — Final Project PBKK

ShopEase adalah aplikasi e-commerce full-stack berbasis CodeIgniter 4 yang mencakup katalog publik, autentikasi multi-role, keranjang persisten, checkout, pembayaran manual, pemenuhan pesanan, dan laporan penjualan.

## Identitas

Very Ardiansyah (5025241026)

## Tautan Proyek

- **Live demo:** https://shopease-fp-production.up.railway.app/
- **Health check:** https://shopease-fp-production.up.railway.app/health
- **Repository aplikasi:** https://github.com/Yreev/FP-PBKK
- **Repository dokumentasi/pengumpulan:** https://github.com/AzzuraeL/SHOPEASE-Web

## Cakupan Fitur

| Area | Fitur utama |
| --- | --- |
| Storefront | Homepage, katalog, pencarian, filter kategori, sorting, pagination, detail produk, galeri gambar |
| Akun | Registrasi, login, logout, profile, address book, session security, role-based access control |
| Belanja | Keranjang guest/session, sinkronisasi keranjang saat login, validasi stok, checkout, ongkir gratis berdasarkan minimum transaksi |
| Pembayaran | Upload bukti transfer privat, verifikasi atau penolakan oleh admin, retry pembayaran yang ditolak |
| Pesanan | Status order dan pembayaran terpisah, audit trail, pembatalan aman, konfirmasi pesanan selesai |
| Operasional | Manajemen produk/kategori, update stok, packing, kurir, nomor resi, status pengiriman |
| Pelaporan | Dashboard transaksi, omzet terverifikasi, produk terlaris, filter periode, generate laporan PDF (Dompdf), dan ekspor CSV |

## Teknologi

- PHP 8.2+ dan CodeIgniter 4.7.7
- PostgreSQL (Supabase/Railway) atau MySQL
- Dompdf 3.1 (generate laporan transaksi PDF)
- Bootstrap 5.3.9, JavaScript, dan aset frontend responsif
- Docker, Apache, Railway/Render/Koyeb
- PHPUnit dan Google Chrome Headless untuk pengujian fungsional

## Dokumentasi

- **[Dokumentasi teknis lengkap](ShopEase/README.md)** — arsitektur MVC, alur keamanan, ERD 12 tabel, state machine order, pemetaan requirement, screenshot, instalasi, dan pengujian.
- **[Panduan deployment](DEPLOYMENT.md)** — konfigurasi Docker, Railway, PostgreSQL, environment variables, health check, dan troubleshooting.
- **[Schema PostgreSQL/Supabase](ShopEase/database/db_shopease_supabase.sql)** dan **[schema MySQL](ShopEase/database/db_shopease.sql)**.
- **[Kumpulan screenshot](ShopEase/docs/screenshots/)** — alur storefront, checkout, admin, operator, laporan, dan tampilan mobile.

## Struktur Repository

```text
.
├── README.md                 # Ringkasan proyek dan entry point dokumentasi
├── DEPLOYMENT.md             # Panduan deployment cloud
├── render.yaml               # Blueprint deployment Render
└── ShopEase/
    ├── app/                  # Controllers, Models, Views, Filters, Config
    ├── database/             # Migrations, seeders, schema SQL
    ├── docs/screenshots/     # Bukti visual fitur aplikasi
    ├── public/               # Webroot dan aset publik
    ├── tests/                # Unit, feature, security, dan browser tests
    ├── Dockerfile
    └── composer.json
```

## Menjalankan Secara Lokal

```powershell
Set-Location -LiteralPath .\ShopEase
composer install
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }

# Isi DATABASE_URL atau konfigurasi database lokal pada .env
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve
```

Buka `http://localhost:8080/`. Untuk membuat akun admin, operator, atau customer pada lingkungan lokal maupun produksi, gunakan perintah CLI berikut:

```powershell
php spark shopease:create-user "Nama Lengkap" user@domain.com admin
```

> Kredensial akun tidak dicantumkan pada dokumentasi publik. Untuk detail akun awal hasil seeding lokal, periksa kode sumber seeder secara lokal dan segera ubah/hapus akun bawaan sebelum digunakan di lingkungan produksi.

## Verifikasi Kualitas

```powershell
composer audit
php spark routes
vendor\bin\phpunit --no-coverage --testdox
```

Implementasi mencakup CSRF, session regeneration, RBAC, validasi upload, private payment proof, query terparameterisasi, security headers, proteksi IDOR, validasi stok atomik, dan sanitasi ekspor CSV.

## Lisensi

Proyek ini menggunakan lisensi MIT. Lihat [ShopEase/LICENSE](ShopEase/LICENSE).
