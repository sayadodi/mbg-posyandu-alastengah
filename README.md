<div align="center">
  <img src="public/assets/brand/logo-emblem.png" alt="Logo Posyandu Desa Alastengah" width="96" height="96" />

  <h1>MBG DataReader — Posyandu Desa Alastengah</h1>

  <p>
    <strong>Platform Layanan Informasi Warga &amp; Manajemen Data Penerima Program Makan Bergizi Gratis (MBG) berbasis web untuk Posyandu Desa Alastengah.</strong>
  </p>

  <p>
    <strong>🌐 Akses Aplikasi Live:</strong>
    <a href="https://posyandu-alastengah.my.id/" target="_blank"><strong>https://posyandu-alastengah.my.id/</strong></a>
    &nbsp;&middot;&nbsp;
    <a href="https://posyandu-alastengah.my.id/cakupan" target="_blank">Data Cakupan</a>
    &nbsp;&middot;&nbsp;
    <a href="https://posyandu-alastengah.my.id/panduan" target="_blank">Panduan Warga</a>
    &nbsp;&middot;&nbsp;
    <a href="https://posyandu-alastengah.my.id/login" target="_blank">Login Petugas</a>
  </p>

  <p>
    <a href="https://posyandu-alastengah.my.id/" target="_blank">
      <img src="https://img.shields.io/badge/Portal%20Resmi-posyandu--alastengah.my.id-1B4332?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Portal Resmi Posyandu Desa Alastengah" />
    </a>
    <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12" />
    <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.2+" />
    <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL / MariaDB" />
    <img src="https://img.shields.io/badge/Telegram%20Bot-AES--256%20Backup-26A5E4?style=for-the-badge&logo=telegram&logoColor=white" alt="Telegram Backup Bot AES-256" />
    <img src="https://img.shields.io/badge/PHPUnit-27%20Passed%20(611%20Assertions)-1B4332?style=for-the-badge&logo=phpunit&logoColor=white" alt="PHPUnit 27 Passed" />
  </p>

  <br />

  <a href="https://posyandu-alastengah.my.id/" target="_blank">
    <img src="public/assets/brand/og-image.webp" alt="Tampilan Portal Resmi Posyandu Desa Alastengah" width="860" />
  </a>
</div>

---

## Tentang Aplikasi

**MBG DataReader** adalah aplikasi web yang dirancang khusus untuk mendampingi kegiatan pendataan dan pelayanan **Program Makan Bergizi Gratis (MBG)** di **Posyandu Desa Alastengah**. Aplikasi ini mengelola empat kelompok sasaran prioritas — **Ibu Hamil**, **Ibu Menyusui**, **Batita**, dan **Balita** — dari hulu ke hilir dalam satu sistem yang cepat, rapi, dan ramah perangkat seluler.

Alih-alih memisahkan website informasi warga dan aplikasi administrasi kader, MBG DataReader menyatukan **tiga ruang kerja terisolasi** dalam satu aplikasi:

1. **Portal Publik Warga** — sarana pengecekan mandiri status kepesertaan menggunakan 16 digit NIK dengan perlindungan privasi ketat (*server-side data masking*), transparansi statistik cakupan desa, serta panduan layanan.
2. **Panel Operasional Kader & Super Admin** — ruang kerja harian petugas Posyandu per dusun dengan validasi otomatis standar NIK & usia, arsip Master Data Ibu yang tidak pernah hilang, import/export Excel resmi (`template-04`), hingga laporan PDF ber-kop desa.
3. **Konsol Pantau Sistem Developer & Bot Telegram** — sistem pemantauan kesehatan aplikasi, audit aktivitas teknis tanpa membuka data pribadi warga, mode pemeliharaan 1-klik, dan bot backup otomatis terenkripsi **AES-256** langsung ke Telegram.

---

## Siapa yang Menggunakan Aplikasi Ini?

| Peran | Ruang Akses | Kemampuan Utama |
| :--- | :--- | :--- |
| **Warga Desa** | Portal Publik (`/`, `/cakupan`, `/panduan`) | Cek status kepesertaan dengan 16 digit NIK tanpa login, unduh/cetak bukti status ber-kop resmi, dan pantau ringkasan cakupan desa secara transparan. |
| **Petugas Dusun (Kader)** | Panel Petugas (`/dashboard`, `/penerima/*`, `/master-ibu`, `/export`) | Input, perbarui, pindahkan kategori, dan cetak data penerima khusus wilayah dusunnya sendiri secara cepat di HP maupun laptop. |
| **Super Admin Posyandu** | Seluruh Panel Manajemen + Wilayah, Kolom Dinamis & Akun | Mengelola data lintas seluruh dusun, impor/ekspor massal Excel & PDF, menambah kolom ukur dinamis, serta mengatur akun petugas dusun. |
| **Developer Sistem** | Panel Monitor (`/dev/monitor`) + Bot Telegram | Memantau kesehatan DB/server, log error, riwayat aktivitas teknis, backup AES-256, dan mode pemeliharaan **tanpa menampilkan data pribadi warga** secara default, dengan opsi buka izin penuh sementara bila diperlukan untuk penanganan teknis. |

---

## Fitur Unggulan

### 1. Portal Publik Warga — Cepat, Jelas & Ramah Privasi
- **Verifikasi NIK 16 Digit Instan:** formulir otomatis berformat 4×4 digit dengan *skeleton loading* dan 3 status resmi (**Terdaftar Aktif**, **Proses Verifikasi**, **Belum Terdaftar**).
- **Perlindungan Data Pribadi (*Server-Side Masking*):** nama disamarkan (`S*** R*****`) dan NIK disamarkan (`3513••••••••0004`); data sensitif seperti tanggal lahir, HPHT, LILA, alamat, dan nama orang tua tidak pernah dikirim ke browser publik.
- **Bukti Status Siap Cetak:** warga berstatus aktif dapat mencetak atau menyimpan bukti pengecekan resmi ber-emblem Posyandu Desa Alastengah.
- **Transparansi Cakupan Desa (`/cakupan`):** ringkasan jumlah penerima per kategori dan per dusun tanpa membuka identitas individu.

### 2. Pendataan Cerdas & Validasi Otomatis untuk Kader
- **Alur Siklus Satu Arah (*Forward-Only Lifecycle*):** perpindahan status penerima tervalidasi dari `Ibu Hamil → Ibu Menyusui → Batita → Balita`, lengkap dengan pemindahan data pendamping secara otomatis.
- **Master Data Ibu Persisten (`/master-ibu`):** data ibu tetap tersimpan aman meskipun anak sudah lulus Balita (> 59 bulan) sehingga langsung siap ditarik kembali pada kehamilan berikutnya — dilengkapi pencarian AJAX, indikator `[Aktif: ...]`, deteksi otomatis NIK 16 digit, serta tombol **Batal pakai Master**.
- **Indikator Validasi 3 Warna (Hijau / Kuning / Merah):** memeriksa kesesuaian digit tanggal lahir & jenis kelamin pada NIK, rentang usia sasaran, batas HPHT (maks. 11 bulan), dan kelengkapan data pendamping secara otomatis.
- **Kolom Ukur Dinamis:** Super Admin dapat menambah kolom pendataan tambahan (misal berat badan, tinggi badan, atau catatan gizi) yang otomatis muncul di form, tabel, dan deteksi impor Excel.
- **Aman untuk Kerja Paralel Multi-Kader:** menggunakan transaksi database dan ***Optimistic Locking*** (`expected_updated_at`) agar dua kader di dusun yang sama tidak saling menimpa data tanpa sadar.

### 3. Import & Export Skala Besar (*Big Data Ready*)
- **Export Resmi `template-04` (Streaming XML):** menulis ribuan baris langsung secara *streaming* (`cursor` / `chunk`) sehingga sangat ringan di server *shared hosting* sambil mempertahankan format, dropdown, dan rumus asli template resmi.
- **Import Multi-Sheet Otomatis:** mendukung file `template-04` maupun spreadsheet multi-sheet standar lengkap dengan deteksi kolom dinamis dan pratinjau konfirmasi.
- **Laporan Excel & PDF Siap Cetak:** ekspor Excel multi-sheet dan laporan PDF A4 *landscape* ber-kop resmi Posyandu Desa Alastengah.

### 4. Tangguh di Kondisi Lapangan Desa (*Field-Ready UX*)
- **Penjaga Koneksi Offline (*Lost-Network Guard*):** mendeteksi secara langsung saat sinyal HP/internet terputus, menampilkan layar informasi selaras tema Portal (bukan layar error bawaan browser), mencegah pengiriman form yang membuat ketikan kader hilang, dan otomatis pulih saat sinyal kembali.
- **Anti *Session Expired* (`419`):** pembaruan sesi & token CSRF berjalan otomatis di latar belakang tiap 25 menit maupun saat layar HP dibuka kembali di sela antrean Posyandu.
- **Halaman Error HTTP Ramah Kader:** seluruh status error (`403`, `404`, `419`, `429`, `500`, `503`) tampil rapi dengan penjelasan berbahasa Indonesia sederhana, langkah perbaikan, dan tombol 1-klik **Salin Info** untuk melapor ke admin.
- **Navigasi Cepat (PJAX + Prefetch):** perpindahan menu terasa instan baik di Portal Warga maupun Panel Admin.

### 5. Operasional Sistem, Backup Telegram AES-256 & Mode Pemeliharaan
- **Bot Telegram Backup Interaktif (Bahasa Indonesia):**
  - Backup database murni berbasis PHP PDO tanpa ketergantungan perintah shell eksternal, dikemas menjadi arsip **`.zip` terkunci sandi AES-256** dengan rotasi otomatis 30 hari.
  - Kendali penuh via tombol interaktif dan perintah Telegram: `/menu`, `/backup`, `/otomatis`, `/setjam HH:MM`, `/status`, `/kesehatan`, `/aktivitas`, `/maintenance`, dan `/riwayat`.
  - **Peringatan Error Server Otomatis:** jika terjadi gangguan `HTTP 500`, bot langsung mengirim laporan teknis ringkas ke Telegram admin (dengan *cooldown* anti-spam 5 menit dan tanpa data pribadi/NIK warga).
- **Panel Pantau Sistem Khusus Developer (`/dev/monitor`):**
  - Tersembunyi (`404`) dari peran non-Developer dan secara default berjalan dalam **Mode Pantau Sistem** tanpa menampilkan data warga Posyandu.
  - Menampilkan kesehatan & latensi database, versi runtime & ekstensi PHP, status jadwal/cron backup, **Audit Log aktivitas teknis**, viewer log Laravel (`ALL` / `WARNING` / `ERROR`), aksi perawatan 1-klik, dan tombol **Buka Semua Akses Data Posyandu** (dengan banner pengingat aktif) bila diperlukan untuk dukungan teknis.
- **Mode Pemeliharaan (`HTTP 503`) 1-Klik:** dapat dinyalakan/dimatikan dari `/dev/monitor` maupun Bot Telegram (`/maintenance on` / `off`) dengan pesan dan perkiraan durasi kustom bagi warga & kader, tanpa mengunci akses Developer maupun webhook Telegram.

---

## Keamanan & Performa

| Aspek | Penerapan |
| :--- | :--- |
| **Security Headers (OWASP)** | Middleware [`SecurityHeaders`](app/Http/Middleware/SecurityHeaders.php): `CSP` ketat (`frame-ancestors 'none'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `HSTS` (HTTPS), serta `Cache-Control: no-store` untuk halaman terautentikasi. |
| **Autentikasi & Isolasi Akses** | Proteksi brute-force login (5x gagal / 60 detik), *rate limiting* API publik (`12/menit`), login (`20/menit`), dan webhook Telegram (`40/menit` + `hash_equals` *secret token*), honeypot anti-bot, serta pemisahan ketat 3 peran (`petugas_dusun`, `super_admin`, `developer`). |
| **Integritas & Privasi Data** | Sanitasi **Excel Formula Injection (CWE-1236)**, *escape wildcard* `LIKE`, proteksi hapus relasional Master Ibu & Dusun, serta Audit Log teknis tanpa menyimpan nama/NIK warga. |
| **Skalabilitas** | 7 indeks database teroptimasi, agregasi tunggal `GROUP BY` + cache, pagination ringan, *chunked upsert* `MasterIbu::bulkSync`, dan `Select2` AJAX. |

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.2+, Laravel 12, MySQL / MariaDB
- **Frontend:** Blade Templates, Vanilla JavaScript (PJAX, Prefetch, Network Guard), Bootstrap 5.3 (Panel Admin), Custom Civic Editorial CSS (`Playfair Display` + `Plus Jakarta Sans`) untuk Portal Publik
- **Dokumen & Arsip:** PhpSpreadsheet 5 (`ZipArchive` streaming XML & enkripsi AES-256), DomPDF (`barryvdh/laravel-dompdf`)
- **Integrasi & Otomasi:** Telegram Bot API (Webhook HTTPS + Inline Keyboard), Laravel Scheduler / Cron
- **Pengujian:** PHPUnit 11 (**27 Feature & Unit Tests, 611 Assertions**)

---

## Menjalankan Secara Lokal

### Prasyarat
- PHP `>= 8.2` (ekstensi `pdo_mysql`, `pdo_sqlite`, `zip`, `mbstring`, `xml`, `gd`, `openssl`)
- Composer `>= 2.x`
- MySQL / MariaDB (mis. Laragon / XAMPP)

### Langkah Instalasi
```bash
# 1. Clone repository
git clone https://github.com/sayadodi/mbg-posyandu-alastengah.git
cd mbg-posyandu-alastengah

# 2. Pasang dependensi PHP
composer install

# 3. Salin konfigurasi environment & buat kunci aplikasi
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database (`DB_*`) dan akun awal Super Admin (`SUPER_ADMIN_EMAIL`, `SUPER_ADMIN_PASSWORD`) di file `.env` (serta variabel `TELEGRAM_BACKUP_*` dan `BACKUP_ZIP_PASSWORD` bila ingin mengaktifkan Bot Backup Telegram), lalu jalankan:

```bash
# 4. Migrasi database & seeder awal (4 kategori sistem + Super Admin)
php artisan migrate --seed

# 5. (Opsional) Buat akun khusus Developer untuk Panel Pantau Sistem
php artisan mbg:make-developer --email="dev@contoh.local" --password="SandiKuatMinimal8Karakter" --name="Developer Sistem"

# 6. Jalankan server pengembangan lokal
php artisan serve
```

### Pengujian Otomatis
Seluruh alur utama — Portal Publik & *masking* NIK, CRUD & isolasi dusun, Master Ibu, import/export `template-04`, keamanan, Bot Backup Telegram AES-256, halaman error & *network guard*, Panel Monitor Developer, hingga Mode Pemeliharaan — terverifikasi otomatis dengan SQLite *in-memory*:

```bash
vendor/bin/phpunit --testdox
```

---

## Struktur Direktori Ringkas

```text
├── app/
│   ├── Http/
│   │   ├── Controllers/        # Portal, Dashboard, Penerima, MasterIbu, Dusun, Kolom, Export, Pengaturan, DeveloperMonitor, TelegramBackup
│   │   └── Middleware/         # SecurityHeaders, EnsureSuperAdmin, EnsureDeveloper, EnsurePosyanduAccess, CheckAppMaintenance
│   ├── Models/                 # Penerima, MasterIbu, KategoriPenerima, Dusun, KolomDinamis, ActivityLog, User
│   └── Services/               # PenerimaImportService, DatabaseBackupService, TelegramBackupBotService, MaintenanceModeService
├── config/
│   └── backup.php              # Konfigurasi backup terenkripsi & Bot Telegram berbasis environment
├── database/
│   ├── migrations/             # Skema relasional, 7 indeks performa, audit log & peran developer
│   └── seeders/                # KategoriPenerimaSeeder & DatabaseSeeder
├── docs/
│   └── template-import-penerima-manfaat-posyandu.xlsx  # Template resmi kosong (tanpa data warga)
├── public/
│   ├── assets/                 # Logo emblem Posyandu, ilustrasi editorial WebP & aset frontend
│   └── css/                    # portal.css (civic editorial) & app.css (admin panel)
├── resources/views/
│   ├── portal/                 # Halaman publik warga (beranda, cakupan, panduan)
│   ├── dev/                    # Konsol Pantau Sistem khusus Developer
│   ├── errors/                 # Halaman status HTTP kustom (403, 404, 419, 429, 500, 503)
│   └── partials/               # Komponen sidebar, header, PJAX scripts & network-guard
└── tests/Feature/              # 27 automated tests (611 assertions)
```

---

## Lisensi & Komitmen Privasi

Repository ini **tidak menyertakan data asli warga, file backup, token bot, maupun kredensial produksi apa pun**. Seluruh nama dan NIK pada berkas pengujian merupakan data sintetis (*dummy*). Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
