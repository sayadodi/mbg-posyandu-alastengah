<div align="center">
  <img src="public/assets/brand/logo-emblem.png" alt="Logo Posyandu Desa Alastengah" width="96" height="96" />

  <h1>MBG DataReader — Posyandu Desa Alastengah</h1>

  <p>
    <strong>Sistem Informasi, Verifikasi Mandiri Warga, dan Manajemen Data Penerima Program Makan Bergizi Gratis (MBG) berbasis Laravel 12.</strong>
  </p>

  <p>
    <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
    <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL / MariaDB" />
    <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5.3" />
    <img src="https://img.shields.io/badge/PHPUnit-21%20Passed%20(375%20Assertions)-1B4332?style=for-the-badge&logo=phpunit&logoColor=white" alt="PHPUnit Passing" />
  </p>

  <br />

  <img src="public/assets/brand/og-image.webp" alt="Preview Portal Resmi Posyandu Desa Alastengah" width="860" />
</div>

---

## Ringkasan Proyek

**MBG DataReader** dirancang untuk membantu kader Posyandu dan Pemerintah Desa Alastengah mengelola pendataan penerima manfaat program **Makan Bergizi Gratis (MBG)** secara terstruktur, akurat, aman, dan transparan — mencakup 4 kelompok sasaran: **Ibu Hamil**, **Ibu Menyusui**, **Batita**, dan **Balita**.

Aplikasi ini menggabungkan dua pengalaman berbeda dalam satu arsitektur ringan:
1. **Portal Publik Warga (`/`, `/cakupan`, `/panduan`)** — layanan pengecekan mandiri status kepesertaan menggunakan 16 digit NIK dengan penyamaran identitas (*server-side masking*) sehingga tidak membocorkan data sensitif kependudukan maupun kesehatan.
2. **Panel Manajemen Kader & Super Admin (`/dashboard`)** — sistem pendataan multi-dusun berbasis peran (*RBAC*), validasi otomatis standar NIK & usia, arsip **Master Data Ibu** persisten, import/export Excel resmi (`template-04`), laporan PDF ber-kop resmi, serta navigasi parsial (PJAX) yang sangat responsif.

---

## Fitur Utama

### 1. Portal Publik Warga (Ramah Privasi & Instan)
- **Verifikasi NIK 16 Digit Tanpa Reload (AJAX):** validasi format segmen 4×4, skeleton loading, dan 3 status resmi (**Terdaftar Aktif**, **Proses Verifikasi**, **Belum Terdaftar**).
- **Penyamaran Data di Sisi Server:** nama disamarkan (`S*** R*****`) dan NIK disamarkan (`3513••••••••0004`); tanggal lahir, HPHT, LILA, alamat, dan nama orang tua tidak pernah dikirim ke respons publik.
- **Bukti Status Siap Cetak:** warga berstatus aktif dapat langsung mencetak atau menyimpan bukti pengecekan ber-kop resmi Posyandu Desa Alastengah.
- **Transparansi Data Cakupan (`/cakupan`):** statistik agregat per kategori dan per dusun tanpa menampilkan data individu (di-cache dengan query `GROUP BY` terindeks).

### 2. Manajemen Data & Validasi Cerdas
- **Alur Berkelanjutan Satu Arah (*Forward-Only Lifecycle*):** perpindahan kategori tervalidasi dari `Ibu Hamil → Ibu Menyusui → Batita → Balita` dengan pemindahan otomatis data anak pendamping & data ibu.
- **Master Data Ibu Persisten (`/master-ibu`):** data ibu tetap tersimpan aman meskipun anak lulus dari Balita (> 59 bulan), siap dipakai kembali pada siklus kehamilan berikutnya, dilengkapi Select2 AJAX & proteksi hapus relasional.
- **Validasi Indikator 3 Warna (Hijau / Kuning / Merah):** pemeriksaan konsistensi digit 7–12 NIK terhadap tanggal lahir & jenis kelamin, batas usia sasaran, batas HPHT (maks. 11 bulan), serta kelengkapan pendamping.
- **Kolom Dinamis:** Super Admin dapat menambah kolom ukur tambahan (misal berat/tinggi badan) yang otomatis terdeteksi saat import Excel.
- **Kolaborasi Multi-Petugas Aman:** mendukung beberapa akun petugas dalam 1 dusun bekerja paralel dengan **`DB::transaction`**, proteksi NIK unik, dan ***Optimistic Locking*** (`expected_updated_at`) untuk mencegah saling timpa data.

### 3. Import & Export Skala Besar (*Big Data Ready*)
- **Export Resmi `template-04` (Streaming XML):** menulis langsung ke XML `ZipArchive` menggunakan `cursor()` / `chunk(500)` sehingga ribuan hingga puluhan ribu baris tetap hemat RAM dan mempertahankan gaya, dropdown, serta rumus asli template.
- **Import Multi-Sheet & Deteksi Kolom Otomatis:** mendukung workbook `template-04` maupun Excel multi-sheet biasa dengan konfirmasi pembuatan kolom dinamis otomatis.
- **Laporan Excel Multi-Sheet & PDF Ber-Kop:** siap cetak A4 *landscape* lengkap dengan emblem resmi Posyandu Desa Alastengah.

---

## Arsitektur Keamanan & Performa

| Aspek | Implementasi |
| :--- | :--- |
| **Security Headers (OWASP)** | Middleware global [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php): `CSP` ketat (`frame-ancestors 'none'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `HSTS` (HTTPS), dan `Cache-Control: no-store` pada halaman terautentikasi. |
| **Autentikasi & RBAC** | Lockout brute-force login (5x gagal / 60 detik), throttling publik (`12/menit`) & login (`20/menit`), honeypot anti-bot, enkripsi sesi, kebijakan sandi minimal 8 karakter (huruf + angka), isolasi ketat data antar-dusun (`petugas_dusun` vs `super_admin`). |
| **Integritas Data** | Sanitasi **Excel Formula Injection (CWE-1236)**, escape wildcard `LIKE`, token pending import terikat sesi (`hash_equals`), serta proteksi hapus Master Ibu & Dusun yang masih berelasi. |
| **Optimasi Big Data** | 7 composite & lookup database indexes, agregasi tunggal `GROUP BY` + cache, pagination ringan berbasis cursor untuk filter status validasi, *chunked upsert* `MasterIbu::bulkSync`, serta `Select2` AJAX (maks. 25 hasil). |
| **Kecepatan Frontend** | Navigasi parsial **PJAX + hover/touch/idle prefetch** di Portal Warga dan Panel Admin, halaman Login ringan (~24 KB tanpa bundle berat), lazy-init widget modal, serta kompresi GZIP + cache aset statis *immutable*. |

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, MySQL / MariaDB
- **Frontend:** Blade Templates, Vanilla JS (PJAX + Prefetch), Bootstrap 5.3 (Admin), Custom Editorial CSS (`Playfair Display` + `Plus Jakarta Sans`) untuk Portal Publik
- **Dokumen & Laporan:** PhpSpreadsheet 5 (`ZipArchive` streaming XML), DomPDF (`barryvdh/laravel-dompdf`)
- **Pengujian & CI/CD:** PHPUnit 11 (21 Feature & Unit Tests, 375 Assertions), GitHub Actions (automated test + FTPS deploy)

---

## Instalasi Lokal

### Prasyarat
- PHP `>= 8.2` (ekstensi `pdo_mysql`, `pdo_sqlite`, `zip`, `mbstring`, `xml`, `gd`)
- Composer `>= 2.x`
- MySQL / MariaDB (mis. Laragon / XAMPP)

### Langkah Menjalankan
```bash
# 1. Clone repository
git clone https://github.com/sayadodi/mbg-posyandu-alastengah.git
cd mbg-posyandu-alastengah

# 2. Install dependensi PHP
composer install

# 3. Salin konfigurasi environment & buat APP_KEY
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) dan kredensial awal Super Admin (`SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`) di file `.env`, lalu jalankan:

```bash
# 4. Migrasi tabel & seeder awal (4 kategori sistem + 1 akun Super Admin)
php artisan migrate --seed

# 5. Jalankan server lokal
php artisan serve
```

Akses aplikasi melalui:
- **Portal Publik Warga:** `http://127.0.0.1:8000/`
- **Login Petugas / Admin:** `http://127.0.0.1:8000/login`
- **Dashboard Petugas:** `http://127.0.0.1:8000/dashboard`

---

## Menjalankan Pengujian Otomatis

Seluruh fitur utama — termasuk CRUD, isolasi RBAC petugas dusun, validasi NIK & usia, Master Ibu, masking Portal Publik, skala data besar (600+ baris), serta uji keamanan — diuji otomatis menggunakan SQLite in-memory:

```bash
vendor/bin/phpunit --testdox
```

---

## CI/CD & Deployment

Repository ini dilengkapi workflow [`.github/workflows/deploy-infinityfree.yml`](.github/workflows/deploy-infinityfree.yml) dan root [`.htaccess`](.htaccess) yang aman untuk shared hosting (`DocumentRoot` terkunci di `/htdocs`) maupun VPS:
1. Setiap `git push` ke branch `master`, GitHub Actions otomatis menjalankan suite **PHPUnit**.
2. Jika seluruh pengujian lulus dan secrets FTP (`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`) telah dikonfigurasi di GitHub Secrets, workflow membangun dependensi produksi (`composer install --no-dev --optimize-autoloader`) dan menyinkronkan file yang berubah saja ke server tanpa menimpa `.env` produksi.

---

## Struktur Direktori Utama

```text
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Portal, Dashboard, Penerima, MasterIbu, Dusun, Kolom, Export, Pengaturan
│   │   └── Middleware/         # SecurityHeaders (OWASP/CSP) & EnsureSuperAdmin
│   ├── Models/                 # Penerima, MasterIbu, KategoriPenerima, Dusun, KolomDinamis, User
│   └── Services/               # PenerimaImportService (multi-sheet & template-04)
├── database/
│   ├── migrations/             # Skema relasional + 7 index performa big data
│   └── seeders/                # KategoriPenerimaSeeder & DatabaseSeeder (Super Admin berbasis .env)
├── docs/
│   └── template-import-penerima-manfaat-posyandu.xlsx  # Template resmi kosong (tanpa data pribadi)
├── public/
│   ├── assets/                 # Brand logo, ilustrasi editorial WebP, dan aset inti
│   └── css/                    # portal.css (civic editorial) & app.css (admin panel)
├── resources/views/            # Blade templates Portal Publik & Admin Panel (PJAX-ready)
├── tests/Feature/              # 21 automated tests (375 assertions)
└── .github/workflows/          # CI PHPUnit + Auto-Deploy FTPS
```

---

## Topics

`laravel` · `laravel-12` · `php` · `mysql` · `mariadb` · `posyandu` · `civic-tech` · `mbg` · `pjax` · `phpunit` · `owasp` · `github-actions`

---

## Lisensi & Catatan Privasi

Repository ini **tidak menyertakan data asli warga maupun kredensial produksi**. Seluruh nama dan NIK dalam suite pengujian adalah data dummy sintetis. Dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
