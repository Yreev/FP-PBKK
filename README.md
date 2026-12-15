# Final Project PBKK · ShopEase Full E-Commerce (CodeIgniter 4)

## Ringkasan Proyek

**ShopEase Final Project** adalah implementasi penuh, siap deploy (*production-ready*), dan bebas kerentanan (*0 known vulnerabilities*) dari **Product Requirement Document (PRD) ShopEase v1.0** menggunakan **CodeIgniter 4.7.7**, **PostgreSQL (Supabase) / MySQL (`db_shopease`)**, dan **Bootstrap 5.3.9**.

Seluruh 6 tahap pengembangan telah diimplementasikan secara menyeluruh dalam satu aplikasi terpadu:

1. **Public Storefront Terintegrasi Database** — Homepage, katalog dengan pencarian/filter/sorting/pagination, halaman kategori, dan detail produk + galeri gambar (produk & kategori nonaktif disembunyikan sesuai `BR-002` & `AC-04`).
2. **Authentication, RBAC & Address Book** — Registrasi & login dengan rate limiting, `password_hash()`, `session()->regenerate(true)`, proteksi `AuthFilter` per role (`customer`, `admin`, `operator`), profil `/akun`, dan buku alamat pengiriman.
3. **Product & Inventory Management** — CRUD kategori & produk dengan relasi Foreign Key, multi-upload & galeri gambar (validasi MIME/ekstensi/magic-bytes `getimagesize`), quick stock update, filter stok rendah/habis, dan statistik Dashboard Product.
4. **Persistent Shopping Cart** — Keranjang tamu di session yang otomatis digabung ke tabel `carts`/`cart_items` saat login, ubah kuantitas, batas stok server-side (`BR-003`), dan kalkulasi gratis ongkir reguler ≥ Rp 500.000.
5. **Transactional Checkout & Private Payment Proof** — Checkout dengan proteksi *double-submit* (token idempotensi), harga snapshot (`order_items`), kalkulasi ulang total di backend, pengurangan stok atomik bersyarat (`WHERE stock >= qty`), serta unggah bukti transfer ke direktori **privat** `writable/uploads/payments/` yang dilayani lewat endpoint terotorisasi anti-IDOR.
6. **Order Management, Fulfillment & Sales Reports** — Pemisahan kewenangan ketat: Admin memverifikasi/menolak pembayaran & melihat laporan penjualan + ekspor CSV (anti formula injection), sedangkan Operator/Admin mengelola pengemasan, input kurir/resi, dan audit trail status (`order_status_logs`).

## Tautan Dokumentasi

- **[Dokumentasi Teknis Lengkap (ShopEase/README.md)](ShopEase/README.md)** — Arsitektur MVC + Security Filter, ERD 12 tabel, pemetaan PRD FR-001..FR-020 & AC-01..AC-14, audit keamanan OWASP, 12 tangkapan layar Google Chrome, serta panduan pengujian otomatis.
- **[Panduan Free Cloud Deployment (DEPLOYMENT.md)](DEPLOYMENT.md)** — Panduan deploy gratis menggunakan **Render.com (Docker) + Supabase PostgreSQL**, **Koyeb + Neon**, atau shared hosting PHP+MySQL.
- **[Skrip SQL MySQL](ShopEase/database/db_shopease.sql)** & **[Skrip SQL PostgreSQL / Supabase](ShopEase/database/db_shopease_supabase.sql)** — Skema lengkap 12 tabel.
- **[Docker & Render Blueprint](render.yaml)** — [Dockerfile](ShopEase/Dockerfile) & [docker-entrypoint.sh](ShopEase/docker-entrypoint.sh).

## Status Verifikasi Kualitas & Keamanan

| Pemeriksaan | Hasil |
| --- | --- |
| `composer audit` (Dependensi PHP) | **0 security advisories** (`codeigniter4/framework v4.7.7`) |
| PHPUnit End-to-End & Security Suite | **23 tests, 408 assertions — OK** |
| Google Chrome Headless Smoke Test | **Lulus seluruh alur E-Commerce, 0 runtime errors, 0 CSP violations, 0 horizontal overflow** |
| OWASP Security Headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Content-Security-Policy` (`script-src 'self'` tanpa `unsafe-inline`), `Referrer-Policy`, `Permissions-Policy`, `HSTS` (HTTPS) |

## Menjalankan Lokal Cepat

```powershell
Set-Location -LiteralPath .\ShopEase
composer install
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }

# Atur koneksi MySQL lokal atau DATABASE_URL Supabase pada .env, lalu:
php spark migrate
php spark db:seed DatabaseSeeder
php spark serve
```

Akses `http://localhost:8080/`. Akun demo bawaan seeder:
- **Admin**: `admin@shopease.com` / `AdminShopEase123!`
- **Operator**: `operator@shopease.com` / `OperatorShopEase123!`
- **Customer**: `customer@shopease.com` / `CustomerShopEase123!`
