# Panduan Langkah demi Langkah Free Cloud Deployment — ShopEase Final Project

Panduan ini menjelaskan cara men-deploy **ShopEase Final Project** secara gratis — **khususnya di Railway.app (tanpa kartu kredit untuk free trial/hobby)** baik menggunakan **Railway PostgreSQL bawaan** maupun **Supabase PostgreSQL**, serta alternatif **Render.com** dan **Koyeb**.

---

## Opsi Utama (Tanpa Kartu Kredit): Deploy di Railway.app

Repository aplikasi (`Yreev/FP-PBKK`) sudah dilengkapi [ShopEase/Dockerfile](ShopEase/Dockerfile), [ShopEase/railway.json](ShopEase/railway.json), dan auto-parse `DATABASE_URL` yang otomatis mendukung **Railway Internal PostgreSQL** maupun **Supabase PostgreSQL**. Dokumentasi pengumpulan tersedia di `AzzuraeL/ShopEase`.

### Langkah 1 — Buat Akun Railway & Project Baru
1. Buka [railway.com](https://railway.com/) → klik **Login** → pilih **Login with GitHub** (tidak perlu kartu kredit untuk Free Trial / Free Plan).
2. Di Dashboard Railway, klik **New Project** → pilih **Deploy from GitHub repo**.
3. Pilih repository **`Yreev/FP-PBKK`** → klik **Deploy Now** (atau **Add Variables** dulu).

### Langkah 2 — Set Root Directory ke `ShopEase` (WAJIB!)
Karena `Dockerfile` dan aplikasi berada di dalam folder `ShopEase/`:
1. Klik kartu service **`FP-PBKK`** di canvas Railway → buka tab **Settings**.
2. Cari bagian **Source** → ubah **Root Directory** menjadi:
   ```text
   ShopEase
   ```
3. Tekan Enter / klik tanda centang untuk menyimpan. Railway akan otomatis mendeteksi `ShopEase/Dockerfile` dan `ShopEase/railway.json`!

### Langkah 3 — Tambahkan Database PostgreSQL (Pilih A atau B)

**Cara A — Paling Mudah (PostgreSQL Langsung di dalam Railway):**
1. Kembali ke canvas Project Railway → klik **+ Create** (atau klik kanan canvas) → pilih **Database** → **Add PostgreSQL**.
2. Tunggu ~15 detik sampai service **Postgres** aktif.
3. Klik kembali service **`FP-PBKK`** → buka tab **Variables** → klik **New Variable** (atau **Add Reference**):
   - Key: `DATABASE_URL`
   - Value: `${{Postgres.DATABASE_URL}}`

**Cara B — Pakai Supabase PostgreSQL (500 MB Gratis Permanen):**
1. Buat project gratis di [supabase.com](https://supabase.com/) → klik **Connect → URI → Session pooler** (port `5432`).
2. Di tab **Variables** service **`FP-PBKK`**, isi:
   - Key: `DATABASE_URL`
   - Value: `postgresql://postgres.<PROJECT_REF>:<PASSWORD>@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres`

### Langkah 4 — Generate Public Domain & Isi Environment Variables
1. Di service **`FP-PBKK`** → tab **Settings** → bagian **Networking** → klik **Generate Domain** (biarkan port default `8080` atau kosong — Railway otomatis mengirim `$PORT` yang langsung dibaca `docker-entrypoint.sh`).
2. Salin domain yang dibuat Railway (contoh: `fp-pbkk-production.up.railway.app`).
3. Buka tab **Variables** → klik **RAW Editor** lalu tempel variabel berikut *(ganti URL sesuai domain Railway Anda, WAJIB diakhiri `/`)*:
   ```env
   CI_ENVIRONMENT=production
   app.baseURL=https://fp-pbkk-production.up.railway.app/
   app.indexPage=
   app.forceGlobalSecureRequests=false
   cookie.secure=true
   cookie.httponly=true
   cookie.samesite=Lax
   encryption.key=hex2bin:9f4c2e1b8a7d6f5e4c3b2a1908f7e6d5c4b3a291807f6e5d4c3b2a1908f7e6d5
   SHOPEASE_AUTO_MIGRATE=true
   SHOPEASE_AUTO_SEED=true
   ```
   > *(Ganti nilai `encryption.key` dengan 64 karakter hex acak milik Anda sendiri agar lebih aman!)*
4. Klik **Update Variables** → Railway otomatis men-deploy ulang.

### Langkah 5 — Pantau Deploy Logs & Uji Website
1. Buka tab **Deployments** → klik deployment terbaru → **View Logs**.
2. Tunggu build Docker selesai (~2–3 menit) sampai muncul:
   ```text
   [ShopEase] Running database migrations...
   [ShopEase] Running initial database seeder...
   ```
   dan status deployment menjadi hijau (**Active**).
3. Buka browser Anda:
   - `https://<domain-railway-anda>.up.railway.app/health` → tampil `{"status":"ok","app":"ShopEase"}`.
   - `https://<domain-railway-anda>.up.railway.app/` → Website ShopEase (CozaStore UI) aktif!
   - Login demo di `/login`:
     - **Admin**: `admin@shopease.com` / `AdminShopEase123!`
     - **Operator**: `operator@shopease.com` / `OperatorShopEase123!`
     - **Customer**: `customer@shopease.com` / `CustomerShopEase123!`

### Langkah 6 — Pasca-Deploy (Wajib)
1. Kembali ke tab **Variables** → ubah `SHOPEASE_AUTO_SEED` menjadi `false` → **Deploy**.
2. Daftar akun Admin pribadi lewat `/register`, lalu jalankan SQL `UPDATE users SET role = 'admin' WHERE email = 'email.anda@domain.com';` di tab **Data / Query** service Postgres Railway (atau Supabase SQL Editor).

---

## Opsi Alternatif: Deploy di Render.com + Supabase

## Ringkasan Alur Deployment

```text
1. Push kode ke GitHub
        ↓
2. Buat akun & database PostgreSQL gratis di Supabase → salin Session Pooler URI
        ↓
3. Buat akun di Render.com → hubungkan GitHub → Deploy via Blueprint (render.yaml)
        ↓
4. Isi DATABASE_URL & app.baseURL → Render build Docker & auto-migrate ke Supabase
        ↓
5. Verifikasi /health, buka website, login Admin/Customer, & matikan SHOPEASE_AUTO_SEED
```

---

## Tahap 1 — Push Proyek `D:\PBKK\FP` ke GitHub

> Lewati pembuatan akun jika Anda sudah memiliki akun GitHub.

1. Buka [github.com](https://github.com/) → klik **Sign up** (atau **Sign in** jika sudah punya akun).
2. Setelah login, klik tombol **`+`** di pojok kanan atas → pilih **New repository**.
3. Isi detail repository:
   - **Repository name**: `ShopEase-FP` *(bebas, misalnya `PBKK-FP-ShopEase`)*
   - **Visibility**: `Public` atau `Private` *(keduanya didukung Render gratis)*
   - **Jangan** centang *Add a README*, *.gitignore*, atau *license* (karena sudah ada di lokal).
4. Klik **Create repository**, lalu salin URL HTTPS repository (contoh: `https://github.com/username/ShopEase-FP.git`).
5. Buka PowerShell di komputer Anda dan jalankan:
   ```powershell
   Set-Location -LiteralPath D:\PBKK\FP
   git remote add origin https://github.com/<USERNAME>/<NAMA-REPO>.git
   git push -u origin main
   ```
6. Refresh halaman GitHub Anda dan pastikan file `render.yaml`, `README.md`, `DEPLOYMENT.md`, serta folder `ShopEase/` sudah tampil.

---

## Tahap 2 — Buat Akun & Database PostgreSQL Gratis di Supabase

Supabase menyediakan database **PostgreSQL 500 MB gratis** yang langsung kompatibel dengan migrasi ShopEase.

1. Buka [supabase.com](https://supabase.com/) → klik **Start your project**.
2. Klik **Continue with GitHub** → izinkan akses akun GitHub Anda.
3. Jika diminta membuat Organization, beri nama bebas (mis. `Personal`), pilih plan **Free ($0/month)** → klik **Create organization**.
4. Klik **New project**, lalu isi:
   - **Project name**: `shopease-fp`
   - **Database Password**: buat password kuat **hanya huruf dan angka** (mis. `ShopEase2026Aman99`) agar tidak perlu URL-encoding di connection string. **Catat password ini baik-baik!**
   - **Region**: pilih **Southeast Asia (Singapore)** agar latensi dari Indonesia paling rendah.
5. Klik **Create new project** dan tunggu 1–2 menit hingga status proyek menjadi hijau (**Active**).
6. Ambil **Connection String (Session Pooler — IPv4 Compatible)**:
   - Di bagian atas halaman dashboard Supabase, klik tombol **Connect** (atau masuk ke **Project Settings → Database**).
   - Pilih tab **Connection String** → pilih **URI**.
   - Pada dropdown **Method**, pastikan memilih **Session pooler** *(JANGAN pakai Direct connection karena Direct connection Supabase menggunakan IPv6-only yang sering ditolak oleh Render Free)*.
   - Salin URI yang muncul. Formatnya terlihat seperti:
     ```text
     postgresql://postgres.<PROJECT_REF>:[YOUR-PASSWORD]@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres
     ```
7. Ganti teks `[YOUR-PASSWORD]` (beserta tanda kurung sikunya!) dengan password database yang Anda buat di langkah 4. Contoh hasil akhir yang benar:
   ```text
   postgresql://postgres.abcdefghijklmno:ShopEase2026Aman99@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres
   ```
   > **Catatan**: Jika password Anda telanjur memakai simbol khusus, encode simbolnya: `@` → `%40`, `#` → `%23`, `$` → `%24`, `%` → `%25`, `/` → `%2F`.

---

## Tahap 3 — Buat Akun Render.com & Deploy Website

Render.com menyediakan **Free Web Service (Docker)** lengkap dengan SSL/HTTPS otomatis (`https://*.onrender.com`) tanpa perlu kartu kredit.

### 3.1 Membuat Akun Render.com

1. Buka [render.com](https://render.com/) → klik **Get Started for Free**.
2. Pilih **GitHub** untuk mendaftar/login langsung dengan akun GitHub Anda.
3. Lakukan verifikasi email jika diminta Render, lalu selesaikan onboarding singkat hingga masuk ke **Render Dashboard**.

### 3.2 Deploy 1-Klik Menggunakan Blueprint (`render.yaml`)

1. Di Render Dashboard, klik tombol **New +** di pojok kanan atas → pilih **Blueprint**.
2. Klik **Connect account** (jika GitHub belum terhubung) → pilih repository `ShopEase-FP` Anda (bisa pilih *Only select repositories* → `ShopEase-FP`) → klik **Connect**.
3. Render akan otomatis mendeteksi file [render.yaml](render.yaml) di root repo Anda:
   - Service name: `shopease-fp`
   - Runtime: `Docker` (`ShopEase/Dockerfile`)
   - Plan: `Free`
   - Health check: `/health`
4. Beri nama Blueprint (mis. `shopease-fp-blueprint`), lalu isi **2 Environment Variables** yang diminta pada form Blueprint:
   - **`DATABASE_URL`**: Paste URI **Session pooler** Supabase dari Tahap 2 (yang sudah diganti password-nya).
   - **`app.baseURL`**: Isi sementara `https://shopease-fp.onrender.com/` *(harus diawali `https://` dan **diakhiri garis miring `/`**; nanti disesuaikan jika Render memberi suffix acak pada URL Anda)*.
5. Klik **Apply** (atau **Deploy Blueprint**).

### 3.3 (Alternatif Jika Ingin Setup Manual Tanpa Blueprint)

Jika Anda memilih **New + → Web Service** secara manual:
- **Source Code**: pilih repo `ShopEase-FP` (branch `main`).
- **Root Directory**: `ShopEase`
- **Language / Runtime**: `Docker`
- **Instance Type**: `Free`
- **Health Check Path**: `/health`
- Tambahkan Environment Variables:

| Key | Value |
| --- | --- |
| `CI_ENVIRONMENT` | `production` |
| `app.baseURL` | `https://<nama-service-anda>.onrender.com/` |
| `app.indexPage` | *(kosongkan)* |
| `app.forceGlobalSecureRequests` | `true` |
| `cookie.secure` | `true` |
| `cookie.httponly` | `true` |
| `cookie.samesite` | `Lax` |
| `encryption.key` | Hasil generate random 32-byte (`hex2bin:<64-karakter-hex>`) |
| `DATABASE_URL` | `postgresql://postgres.<REF>:<PASS>@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres` |
| `SHOPEASE_AUTO_MIGRATE` | `true` |
| `SHOPEASE_AUTO_SEED` | `true` |

---

## Tahap 4 — Pantau Build & Sesuaikan `app.baseURL`

1. Klik service **`shopease-fp`** di Render Dashboard → buka tab **Logs**.
2. Tunggu proses build Docker selesai (sekitar **2–4 menit** untuk build pertama).
3. Di akhir log, pastikan muncul baris berikut:
   ```text
   [ShopEase] Running database migrations...
   Running all new migrations...
   [ShopEase] Running initial database seeder...
   Seeded: App\Database\Seeds\DatabaseSeeder
   AH00558: apache2: ...
   ==> Your service is live 🎉
   ```
4. Lihat URL publik yang diberikan Render di bagian kiri atas halaman service (misalnya `https://shopease-fp-a1b2.onrender.com`).
5. **Penting**: Jika URL yang diberikan Render berbeda dari `https://shopease-fp.onrender.com/`, masuk ke tab **Environment**:
   - Edit `app.baseURL` menjadi persis URL Render Anda **dengan garis miring `/` di akhir**, misalnya:
     `https://shopease-fp-a1b2.onrender.com/`
   - Klik **Save Changes** (Render akan restart cepat ~20 detik).

---

## Tahap 5 — Verifikasi Website Sudah Berfungsi Penuh

Buka URL aplikasi Anda di browser dan lakukan pemeriksaan berikut:

1. **Cek Health Endpoint**:
   Buka `https://<url-anda>.onrender.com/health` → harus menampilkan:
   ```json
   {"status":"ok","app":"ShopEase"}
   ```
2. **Cek Etalase Publik & Katalog DB**:
   - Buka `https://<url-anda>.onrender.com/` → halaman utama tampil dengan 5 kategori aktif & 8 produk aktif dari database Supabase (produk/kategori nonaktif tersembunyi).
   - Buka `/katalog` → coba pencarian (`Kopi`), filter kategori, dan urutkan harga.
3. **Uji Alur Transaksi Lengkap**:
   - **Customer**: Login di `/login` menggunakan `customer@shopease.com` / `CustomerShopEase123!` (atau daftar akun baru di `/register`) → tambah produk ke keranjang → buka `/checkout` → buat pesanan → unggah bukti transfer di `/pesanan/<NO-ORDER>`.
   - **Admin**: Login menggunakan `admin@shopease.com` / `AdminShopEase123!` → buka `/admin/orders` → lihat bukti bayar privat → klik **Setujui & Verifikasi Pembayaran** → cek `/admin/reports` & klik **Unduh CSV**.
   - **Operator**: Login menggunakan `operator@shopease.com` / `OperatorShopEase123!` → buka `/admin/orders` → pilih status **Dikirim**, isi kurir & nomor resi → simpan.
   - **Customer**: Login kembali → buka `/pesanan/<NO-ORDER>` → klik **Pesanan Diterima (Selesai)**.
4. **Cek Tabel di Supabase**:
   Buka dashboard Supabase → menu **Table Editor** → Anda akan melihat ke-12 tabel (`users`, `categories`, `products`, `product_images`, `addresses`, `carts`, `cart_items`, `orders`, `order_items`, `payments`, `shipments`, `order_status_logs`) terisi data transaksi secara real-time!

---

## Tahap 6 — Langkah Keamanan Pasca-Deploy (Wajib)

1. **Matikan Auto-Seed Setelah Deploy Pertama**:
   Di Render Dashboard → tab **Environment** → ubah `SHOPEASE_AUTO_SEED` dari `true` menjadi `false` → **Save Changes**.
   *(Biarkan `SHOPEASE_AUTO_MIGRATE=true` agar migrasi masa depan tetap berjalan otomatis).*
2. **Ganti Password Akun Demo / Buat Admin Produksi**:
   - Daftar akun baru lewat `/register` dengan email dan password kuat milik Anda sendiri.
   - Buka **Supabase Dashboard → SQL Editor** dan jalankan:
     ```sql
     UPDATE users SET role = 'admin' WHERE email = 'email.admin.anda@domain.com';
     -- Opsional: hapus akun demo bawaan seeder setelah admin asli aktif
     DELETE FROM users WHERE email IN ('admin@shopease.com', 'operator@shopease.com', 'customer@shopease.com');
     ```
3. **Jaga Supabase & Render Tetap Aktif (Opsional — Gratis)**:
   - Supabase Free mem-pause database jika tidak ada aktivitas selama 7 hari, dan Render Free sleep setelah 15 menit idle.
   - Buat monitor gratis di [uptimerobot.com](https://uptimerobot.com/) yang mem-ping `https://<url-anda>.onrender.com/health` (atau `/`) setiap 14 menit agar layanan tetap hangat saat masa demo/presentasi.

---

## Troubleshooting Umum

| Gejala / Error | Penyebab | Solusi |
| --- | --- | --- |
| `could not connect to server: Network is unreachable` | Memakai **Direct Connection** (IPv6) dari Supabase | Ganti `DATABASE_URL` dengan **Session pooler** (host `*.pooler.supabase.com`, port `5432`) |
| `password authentication failed` | Password masih tertulis `[YOUR-PASSWORD]` atau mengandung karakter spesial belum di-encode | Ganti `[YOUR-PASSWORD]` tanpa kurung siku, atau reset password DB Supabase dengan huruf+angka saja |
| CSS / gambar tidak muncul atau form redirect ke `http://localhost:8080` | `app.baseURL` belum sesuai URL Render atau tidak diakhiri `/` | Set `app.baseURL` ke `https://<url-anda>.onrender.com/` (wajib `https://` + trailing `/`) |
| Halaman pertama kali dibuka lambat (~30 detik) | Normal pada Render Free tier setelah idle >15 menit (cold start container) | Tunggu 20–30 detik; request berikutnya langsung cepat |
| Gambar upload hilang setelah redeploy/restart | Filesystem container Render Free bersifat *ephemeral* | Data DB Supabase tetap aman permanen; untuk upload permanen jangka panjang integrasikan **Supabase Storage** (gratis 1 GB) atau **Cloudflare R2** |

---

## Opsi Alternatif Gratis Lainnya

### Alternatif A — Koyeb (Free Docker) + Neon / Supabase PostgreSQL
1. Daftar di [app.koyeb.com](https://app.koyeb.com/) (login GitHub) → **Create Web Service** → pilih repo `ShopEase-FP`.
2. Pilih builder **Dockerfile**, set **Work directory** = `ShopEase`, **Port** = `8080`, **Region** = Singapore.
3. Masukkan seluruh Environment Variables yang sama seperti tabel di Tahap 3.3, lalu klik **Deploy**.

### Alternatif B — Uji Docker Secara Lokal Sebelum Deploy
```powershell
Set-Location -LiteralPath D:\PBKK\FP\ShopEase
docker build -t shopease-fp .
docker run --rm -p 8080:8080 `
  -e CI_ENVIRONMENT=production `
  -e app.baseURL=http://localhost:8080/ `
  -e DATABASE_URL="postgresql://postgres.<REF>:<PASS>@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres" `
  -e SHOPEASE_AUTO_MIGRATE=true `
  -e SHOPEASE_AUTO_SEED=true `
  shopease-fp
```
