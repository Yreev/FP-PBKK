# ShopEase — Full E-Commerce CodeIgniter 4 (Final Project PBKK)

**Live demo:** https://shopease-fp-production.up.railway.app/ · **Health:** https://shopease-fp-production.up.railway.app/health

**ShopEase** adalah aplikasi e-commerce utuh berbasis **CodeIgniter 4.7.7**, **PostgreSQL (Supabase) / MySQL (`db_shopease`)**, dan **Bootstrap 5.3.9** yang memenuhi seluruh spesifikasi **PRD ShopEase v1.0** (`FR-001` s.d. `FR-020`, `BR-001` s.d. `BR-012`, `AC-01` s.d. `AC-14`), diperkuat standar keamanan **OWASP Top 10** (`0 known vulnerabilities`), dan siap di-deploy gratis ke cloud menggunakan Docker + Supabase.

## Daftar Isi

- [Arsitektur & ERD 12 Tabel](#arsitektur--erd-12-tabel) · [Cakupan PRD & Business Rules](#cakupan-prd--business-rules)
- [Audit Keamanan & 0-Vulnerability Hardening](#audit-keamanan--0-vulnerability-hardening) · [Tampilan Aplikasi (12 Screenshot Chrome)](#tampilan-aplikasi-12-screenshot-chrome)
- [Instalasi Lokal & Cloud Deploy](#instalasi-lokal--cloud-deploy) · [Pengujian Otomatis](#pengujian-otomatis)

## Arsitektur & ERD 12 Tabel

### Alur Sistem & Lapisan Keamanan

```mermaid
flowchart LR
    B["Browser (Guest / Customer / Operator / Admin)"] --> F1["Global Filters: CSRF + InvalidChars"]
    F1 --> R["Config/Routes.php"]
    R --> F2["AuthFilter (Strict RBAC per Role)"]
    F2 --> C["Controllers (Storefront / Cart / Checkout / Order / Admin)"]
    C --> M["Models & Atomic DB Transactions"]
    M --> DB[("PostgreSQL Supabase / MySQL / SQLite3")]
    C --> U1["Public Uploads (public/uploads/products/)"]
    C --> U2["Private Proofs (writable/uploads/payments/)"]
    C --> F3["After Filter: SecurityHeadersFilter (CSP, DENY, nosniff)"]
```

### Entity-Relationship Diagram (12 Tabel)

```mermaid
erDiagram
    USERS ||--o{ ADDRESSES : owns
    USERS ||--o| CARTS : has
    USERS ||--o{ ORDERS : places
    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ PRODUCT_IMAGES : has
    CARTS ||--o{ CART_ITEMS : contains
    PRODUCTS ||--o{ CART_ITEMS : referenced_in
    ORDERS ||--|{ ORDER_ITEMS : snapshots
    ORDERS ||--|| PAYMENTS : tracks
    ORDERS ||--|| SHIPMENTS : fulfills
    ORDERS ||--o{ ORDER_STATUS_LOGS : audits
```

### State Machine Pesanan & Pembayaran (Terpisah — BR-008)

- **Order Status**: `pending_payment` → `waiting_verification` → `processing` → `shipped` → `completed` (atau `cancelled` sebelum pembayaran diverifikasi, disertai pengembalian stok otomatis).
- **Payment Status**: `unpaid` → `submitted` → `verified` (atau `rejected` dengan catatan agar customer dapat mengunggah ulang bukti valid).
- **Shipment Status**: `pending` → `packed` → `shipped` (wajib kurir & nomor resi) → `delivered`.

## Cakupan PRD & Business Rules

| Kriteria | Ringkasan Implementasi | Verifikasi Otomatis |
| --- | --- | --- |
| **AC-01 & AC-02** | Registrasi customer, login, logout, hashing `PASSWORD_DEFAULT`, rate limit, regenerasi session | `AuthSystemTest` |
| **AC-03 & AC-04** | CRUD kategori & produk, upload multi-gambar, produk/kategori nonaktif disembunyikan (`404` di detail) | `ProductManagementTest`, `LandingPageTest` |
| **AC-05 & AC-06** | Pencarian, filter kategori, sorting, pagination katalog, keranjang persisten DB + ubah kuantitas | `LandingPageTest`, `EcommerceFlowAndSecurityTest` |
| **AC-07, AC-08, AC-09** | Validasi stok atomik bersyarat (`WHERE stock >= qty`), snapshot nama/harga di `order_items`, total dihitung server | `EcommerceFlowAndSecurityTest` |
| **AC-10 (BR-006)** | Customer hanya dapat melihat pesanan & bukti bayar miliknya sendiri (IDOR dicegah -> `404`/`403`) | `EcommerceFlowAndSecurityTest` |
| **AC-11 (BR-007, BR-011)** | Hanya `admin` yang dapat verifikasi/tolak bukti pembayaran; pesanan terbayar tidak boleh dibatalkan/dihapus | `EcommerceFlowAndSecurityTest` |
| **AC-12** | `operator` & `admin` memperbarui pengemasan, kurir, dan nomor resi (`shipped`); customer konfirmasi selesai | `EcommerceFlowAndSecurityTest` |
| **AC-13 & AC-14** | Responsif desktop `1440px` & mobile `390px`, 0 runtime error, 0 CSP violation, 0 akses tanpa otorisasi | `tests/browser/smoke.cjs` |

## Audit Keamanan & 0-Vulnerability Hardening

| Kategori OWASP | Proteksi yang Diterapkan |
| --- | --- |
| **Vulnerable Components** | Upgraded ke **CodeIgniter 4.7.7** (`composer audit`: **0 advisories**, menutup 13 advisory `<4.7.7`). |
| **Broken Access Control / IDOR** | RBAC ketat di [Routes.php](app/Config/Routes.php) (`auth:customer`, `auth:admin`, `auth:operator`, `auth:admin,operator`), filter `id_user` di `OrderModel::findByNumberForUser()`, serta streaming bukti transfer privat melalui [OrderController::viewPaymentProof()](app/Controllers/OrderController.php). |
| **XSS & Clickjacking** | Escaping `esc()` menyeluruh + [SecurityHeadersFilter.php](app/Filters/SecurityHeadersFilter.php): `Content-Security-Policy` ketat (`script-src 'self'` tanpa `'unsafe-inline'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`. |
| **CSRF & Session Security** | Filter global `csrf` (`tokenRandomize = true`, `regenerate = true`), `invalidchars`, cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` pada HTTPS), `session()->regenerate(true)` saat login/logout, serta token idempotensi sekali pakai pada checkout. |
| **SQL Injection** | 100% Query Builder terparameterisasi, tidak ada interpolasi input pengguna ke SQL mentah, `DBDebug = false` di produksi. |
| **Unrestricted File Upload** | Validasi server-side MIME type, ekstensi, ukuran maks. `2 MB`, magic-bytes (`getimagesize()` / header `%PDF-`), nama file acak (`getRandomName()`), bukti bayar disimpan di luar webroot (`writable/uploads/payments/`), serta `.htaccess` menolak eksekusi script di `public/uploads/products/`. |
| **CSV Formula Injection** | [ReportController::exportCsv()](app/Controllers/Admin/ReportController.php) men-sanitasi sel yang diawali `=`, `+`, `-`, `@`, `\t`, `\r`. |

## Menu, Endpoint, & Akses Non-GUI

1. **Hanya via CLI / Endpoint Langsung (tidak ada tombol GUI sama sekali):**
   - `GET /health` — Endpoint JSON healthcheck (`{"status":"ok","app":"ShopEase"}`) untuk Railway, Docker, dan monitoring.
   - **Membuat / mempromosikan akun `admin` & `operator`** — Sengaja tidak disediakan form GUI (anti *privilege escalation*). Hanya lewat CLI [CreateUser.php](app/Commands/CreateUser.php) (`php spark shopease:create-user`) atau query SQL pada tabel `users`.
   - **Migrasi & Seeding Database** — Hanya lewat CLI (`php spark migrate`, `php spark db:seed DatabaseSeeder`) atau variabel startup `SHOPEASE_AUTO_MIGRATE` / `SHOPEASE_AUTO_SEED`.
2. **Tidak Ada di Navbar Utama (harus lewat URL langsung atau tombol di sub-halaman):**
   - `GET /akun` (Profil & Buku Alamat) bagi `admin` & `operator` — Di [navbar.php](app/Views/layouts/navbar.php), tombol kanan atas mengarah ke `/admin` atau `/operator`, namun rute `/akun` tetap dapat dibuka langsung via address bar.
   - `GET /admin/categories` (Manajemen Kategori) — Tidak muncul di top navbar staff; diakses lewat tombol **Kategori** di dalam `/admin`, `/operator`, `/admin/products`, atau URL langsung `/admin/categories`.
   - `GET /admin/reports/pdf` & `GET /admin/reports/export` (Ekspor PDF & CSV) — Hanya tersedia melalui tombol **Unduh PDF** (Dompdf) dan **Unduh CSV** di halaman `/admin/reports` (khusus `admin`).
   - `GET /bukti-pembayaran/{orderNumber}` — Stream file bukti transfer privat; diakses dari tautan di detail pesanan pemilik atau admin/operator.
3. **Diblokir Secara Sengaja oleh RBAC / Visibilitas:**
   - **Produk & Kategori Nonaktif** (`status = 'tidak_tersedia'` / `is_active = 0`) — Tidak tampil di GUI storefront dan menghasilkan `404` bila diakses langsung; hanya dikelola melalui `/admin/products` dan `/admin/categories`.
   - **Pembatasan Lintas Role** — `admin` & `operator` diblokir dari `/checkout` dan `/pesanan` (khusus `customer`); `operator` diblokir dari `/admin`, `/admin/reports`, dan aksi verifikasi/penolakan pembayaran (khusus `admin`).

## Tampilan Aplikasi (12 Screenshot Chrome)

Seluruh tangkapan layar diambil otomatis oleh **Google Chrome Headless** dengan pemeriksaan ketat **0 runtime error, 0 CSP violation, 0 broken image, dan 0 horizontal overflow**:

### 1. Etalase Publik Terintegrasi Database

![Landing Page DB-Backed](docs/screenshots/01-landing-db.png)
*Gambar 1. Landing page ShopEase mengambil kategori dan produk aktif langsung dari database.*

![Katalog Produk & Pagination](docs/screenshots/02-catalog-pagination.png)
*Gambar 2. Halaman `/katalog` dengan pencarian, filter kategori, sorting, dan pagination Bootstrap 5.*

![Detail Produk](docs/screenshots/03-product-detail.png)
*Gambar 3. Halaman detail produk menampilkan galeri gambar, stok real-time, dan stepper kuantitas.*

### 2. Keranjang Persisten, Checkout & Upload Bukti Bayar

![Keranjang Belanja Persisten](docs/screenshots/04-cart-persistent.png)
*Gambar 4. Keranjang belanja otomatis tersinkron ke DB saat login dengan kontrol ubah kuantitas dan info gratis ongkir.*

![Halaman Checkout](docs/screenshots/05-checkout.png)
*Gambar 5. Formulir checkout dengan buku alamat, pilihan pengiriman, metode pembayaran manual, dan ringkasan item.*

![Detail Pesanan & Bukti Pembayaran Customer](docs/screenshots/06-order-customer-payment.png)
*Gambar 6. Detail pesanan customer menampilkan harga snapshot, tautan bukti pembayaran privat, dan linimasa status.*

### 3. Manajemen Pesanan Admin, Pengiriman Operator & Laporan Penjualan

![Manajemen Pesanan Admin](docs/screenshots/07-admin-orders.png)
*Gambar 7. Halaman `/admin/orders` menampilkan statistik transaksi, filter status pesanan/pembayaran, dan daftar order.*

![Verifikasi Pembayaran Admin](docs/screenshots/08-admin-verify-payment.png)
*Gambar 8. Administrator menyetujui bukti pembayaran sehingga status pesanan beralih ke `Diproses` disertai audit trail.*

![Input Pengiriman & Resi Operator](docs/screenshots/09-operator-shipment.png)
*Gambar 9. Operator memperbarui status pengiriman dan menginput kurir beserta nomor resi.*

![Pesanan Selesai oleh Customer](docs/screenshots/10-order-completed.png)
*Gambar 10. Customer mengonfirmasi penerimaan paket sehingga pesanan berstatus `Selesai` dan pengiriman `Terkirim`.*

![Laporan Penjualan, Ekspor PDF & CSV Admin](docs/screenshots/11-admin-sales-report.png)
*Gambar 11. Halaman `/admin/reports` menyajikan omzet terverifikasi, rekap per status, produk terlaris, serta tombol Unduh PDF (Dompdf) dan Unduh CSV.*

![Tampilan Mobile 390px](docs/screenshots/12-mobile-catalog.png)
*Gambar 12. Tampilan responsif layar ponsel `390×844` piksel tanpa luapan horizontal.*

## Instalasi Lokal & Cloud Deploy

- **Lokal (MySQL / PostgreSQL)**: salin `.env.example` ke `.env`, jalankan `composer install`, `php spark migrate`, `php spark db:seed DatabaseSeeder`, lalu `php spark serve`.
- **Cloud Gratis (Render + Supabase / Koyeb + Neon / Shared Hosting)**: lihat panduan langkah demi langkah pada [../DEPLOYMENT.md](../DEPLOYMENT.md).

## Pengujian Otomatis

```powershell
# 1. Audit kerentanan dependensi PHP
composer audit

# 2. Periksa seluruh rute & filter keamanan
php spark routes

# 3. Jalankan seluruh suite PHPUnit (23 tests, 408 assertions)
vendor\bin\phpunit --no-coverage --testdox

# 4. Jalankan Chrome Headless E-Commerce & Strict CSP Smoke Test
$env:SHOPEASE_CHROME = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
php tests\browser\run.php --capture
```
