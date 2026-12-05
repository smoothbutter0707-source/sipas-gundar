# SIPAS — Sistem Informasi Pendaftaran Sidang Sarjana

Aplikasi web terpusat untuk mengelola seluruh proses administrasi pendaftaran sidang sarjana pada **Program Studi Sistem Informasi, Fakultas Ilmu Komputer dan Teknologi Informasi (FIKTI), Universitas Gunadarma**.

Acuan spesifikasi backend dan aturan bisnis proyek terdokumentasi di [`PRD.md`](./PRD.md).

## Fitur Utama & Peran Pengguna

- **Guest:** Mengakses Landing Page dinamis dan mencari status pengajuan berdasarkan Nama atau NPM (terbatas hanya menampilkan Nama, NPM, dan Status Pengajuan).
- **Mahasiswa:** Registrasi mandiri (`Menunggu Verifikasi`), memantau status verifikasi akun, mengajukan pendaftaran sidang (jalur Reguler/Transfer, jenis Skripsi/Komprehensif) beserta unggah berkas PDF (maks. 10 MB ke private storage), memantau timeline status & riwayat versi berkas, mengunggah ulang berkas berstatus `Tidak Lengkap`, melihat notifikasi in-app, serta melihat profil read-only.
- **Admin (Staf Prodi):** Memverifikasi registrasi akun mahasiswa (`Aktif`/`Ditolak`), mengelola daftar pengajuan (pencarian, filter multi-kriteria, sorting, paginasi), memeriksa berkas PDF dan persyaratan akademik (manual mengacu SIA), menetapkan kategori kendala & catatan dengan prioritas status otomatis, mengakses dashboard monitoring, laporan, ekspor arsip berkas ZIP per angkatan, serta mengubah konten teks Landing Page.
- **Super Admin (Kaprodi/Sekprodi):** Memiliki seluruh kewenangan Admin, ditambah manajemen akun Admin (`+ Tambah Admin`, ubah data, aktif/nonaktif akses), pengelolaan 3 paket materi ujian Komprehensif, dan pengelolaan periode pendaftaran (anti-overlap tanggal, penutupan/pembukaan manual, serta sinkronisasi otomatis via scheduler `sipas:sync-periode`).

---

## Tech Stack

- **Backend:** PHP `^8.3`, Laravel Framework `^13.8`
- **Frontend:** Laravel Blade, Tailwind CSS `^4.0`, Vite `^8.0`
- **Database:** SQLite (default lokal) / MySQL
- **Keamanan & Penyimpanan:** Autentikasi session Laravel, RBAC Middleware (`role`, `mahasiswa.aktif`, `aktif`), Policy kepemilikan data, penyimpanan PDF di private disk (`storage/app/private/sipas_berkas/`), dan `ZipArchive` untuk ekspor arsip.
- **Testing & Code Style:** PHPUnit `^12.5`, Laravel Pint `^1.27`

---

## Panduan Instalasi Lokal

1. **Install dependensi PHP & JavaScript:**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Secara default `.env` menggunakan `DB_CONNECTION=sqlite` dengan file `database/database.sqlite`. Sesuaikan ke konfigurasi MySQL jika diperlukan.)*

3. **Migrasi database & seeder data awal:**
   ```bash
   php artisan migrate:fresh --seed
   ```

4. **Build aset frontend & jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   Untuk mode pengembangan frontend dengan hot reload:
   ```bash
   npm run dev
   ```

5. **Menjalankan Scheduler Periode Pendaftaran (opsional di lokal):**
   ```bash
   php artisan schedule:work
   # atau jalankan manual sekali:
   php artisan sipas:sync-periode
   ```

---

## Kredensial Default Seeder

Seeder awal (`DatabaseSeeder`) menyiapkan data berikut:
- **Super Admin:**
  - **Email:** `superadmin@sipas.gunadarma.ac.id`
  - **Password:** `password`
  - *(Segera ubah kredensial ini pada lingkungan produksi.)*
- **Master Status (`sipas_status`):** `Menunggu`, `Diproses`, `Perlu Perbaikan`, `Selesai`.
- **Paket Komprehensif (`sipas_paket_sidang`):** `Paket 1`, `Paket 2`, dan `Paket 3` (masing-masing 3 mata kuliah).
- **Konten Awal Landing Page (`sipas_landing_page_content`):** 14 slot konten teks awal termasuk pesan penutupan periode.

---

## Struktur File Proyek

```text
sipas-gunadarma/
├── app/                                            # Logika inti backend aplikasi Laravel
│   ├── Console/
│   │   └── Commands/
│   │       └── SyncPeriodePendaftaran.php          # Command scheduler sipas:sync-periode (buka/tutup periode otomatis)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── DashboardController.php         # Agregasi statistik KPI, grafik angkatan & kendala untuk Admin/Super Admin
│   │   │   │   ├── LandingPageController.php       # Edit & update konten teks dinamis Landing Page
│   │   │   │   ├── LaporanController.php           # Rekap laporan pengajuan & streaming ekspor arsip ZIP per angkatan
│   │   │   │   ├── PemeriksaanController.php       # Mulai periksa, update status per berkas, & simpan hasil pemeriksaan
│   │   │   │   ├── PengajuanController.php         # Daftar pengajuan (search, filter multi-kriteria, sort) & detail pemeriksaan
│   │   │   │   └── VerifikasiRegistrasiController.php # Daftar pendaftar & verifikasi akun mahasiswa (Aktif/Ditolak)
│   │   │   ├── SuperAdmin/
│   │   │   │   ├── ManajemenAdminController.php    # CRUD & toggle status aktif akun Admin (khusus Super Admin)
│   │   │   │   ├── PaketKomprehensifController.php # Pengelolaan 3 paket materi ujian Komprehensif
│   │   │   │   └── PeriodeController.php           # Pengelolaan periode pendaftaran (buat, buka/tutup manual, sinkronisasi)
│   │   │   ├── AuthController.php                  # Login internal, cek status aktif akun, & logout
│   │   │   ├── BerkasController.php                # Unduh berkas PDF privat dengan otorisasi BerkasPolicy
│   │   │   ├── Controller.php                      # Base controller Laravel
│   │   │   ├── LandingController.php               # Render Landing Page dinamis & pencarian publik terbatas (/cari-pengajuan)
│   │   │   ├── MahasiswaDashboardController.php    # Dashboard mahasiswa aktif & halaman status verifikasi akun
│   │   │   ├── NotifikasiController.php            # Daftar notifikasi in-app mahasiswa & aksi tandai dibaca
│   │   │   ├── PendaftaranController.php           # Daftar, form pengajuan baru, simpan transaksi, & detail/riwayat mahasiswa
│   │   │   ├── PerbaikanBerkasController.php       # Unggah ulang berkas Tidak Lengkap (versioning & auto-Diproses)
│   │   │   ├── ProfileController.php               # Tampilan profil read-only sesuai role pengguna login
│   │   │   └── RegisterController.php              # Registrasi mandiri khusus Mahasiswa (status Menunggu Verifikasi)
│   │   ├── Middleware/
│   │   │   ├── EnsureMahasiswaVerified.php         # Middleware mahasiswa.aktif (blokir pengajuan jika belum Aktif)
│   │   │   ├── EnsureUserIsActive.php              # Middleware aktif (paksa logout jika sipas_user_aktif = false)
│   │   │   └── RoleMiddleware.php                  # Middleware role (pembatasan akses Mahasiswa, Admin, Super Admin)
│   │   └── Requests/
│   │       ├── Admin/
│   │       │   ├── StorePemeriksaanRequest.php     # Validasi hasil pemeriksaan, kategori kendala, & catatan wajib
│   │       │   ├── UpdateBerkasStatusRequest.php   # Validasi pembaruan status per dokumen berkas
│   │       │   ├── UpdateLandingPageRequest.php    # Validasi pembaruan konten teks Landing Page
│   │       │   └── VerifikasiRegistrasiRequest.php # Validasi keputusan verifikasi akun mahasiswa (setujui/tolak)
│   │       ├── Auth/
│   │       │   ├── LoginRequest.php                # Validasi form login email & password berbahasa Indonesia
│   │       │   └── RegisterMahasiswaRequest.php    # Validasi registrasi mahasiswa (unik NPM & email, min 8 karakter)
│   │       ├── Mahasiswa/
│   │       │   ├── ReuploadBerkasRequest.php       # Validasi berkas perbaikan PDF maksimal 10 MB
│   │       │   └── StorePendaftaranRequest.php     # Validasi dinamis jalur/jenis sidang & multi-upload PDF ≤ 10 MB
│   │       └── SuperAdmin/
│   │           ├── StoreAdminRequest.php           # Validasi pembuatan akun Admin baru
│   │           ├── StorePeriodeRequest.php         # Validasi pembuatan periode pendaftaran baru
│   │           ├── UpdateAdminRequest.php          # Validasi pembaruan nama & email akun Admin
│   │           └── UpdatePaketKomprehensifRequest.php # Validasi ketat 3 paket × tepat 3 materi tidak kosong
│   ├── Models/
│   │   ├── Berkas.php                              # Model tabel sipas_berkas (dokumen PDF & versi unggahan)
│   │   ├── Catatan.php                             # Model tabel sipas_catatan (kategori kendala, catatan, visibilitas)
│   │   ├── LandingPageContent.php                  # Model tabel sipas_landing_page_content (konten teks dinamis)
│   │   ├── LogAktivitas.php                        # Model tabel sipas_log_aktivitas (audit log aksi pengguna)
│   │   ├── Mahasiswa.php                           # Model tabel sipas_mahasiswa (profil NPM & angkatan, relasi 1:1 User)
│   │   ├── Notifikasi.php                          # Model tabel sipas_notifikasi (notifikasi in-app mahasiswa)
│   │   ├── PaketSidang.php                         # Model tabel sipas_paket_sidang (3 paket materi Komprehensif)
│   │   ├── Pendaftaran.php                         # Model tabel sipas_pendaftaran (transaksi pengajuan & accessor kode)
│   │   ├── PeriodePendaftaran.php                  # Model tabel sipas_periode_pendaftaran (jadwal periode sidang)
│   │   ├── RiwayatPeriode.php                      # Model tabel sipas_riwayat_periode (audit perubahan status periode)
│   │   ├── RiwayatStatus.php                       # Model tabel sipas_riwayat_status (kronologi perubahan status pengajuan)
│   │   ├── Status.php                              # Model tabel sipas_status (master status pengajuan)
│   │   └── User.php                                # Model tabel sipas_users (autentikasi, role, & helper dashboardRouteName)
│   ├── Policies/
│   │   ├── BerkasPolicy.php                        # Otorisasi unduh & unggah ulang berkas PDF milik mahasiswa sendiri
│   │   └── PendaftaranPolicy.php                   # Otorisasi akses detail & perbaikan pengajuan milik mahasiswa sendiri
│   ├── Providers/
│   │   └── AppServiceProvider.php                  # Registrasi Gate policy untuk Pendaftaran & Berkas
│   └── Services/
│       ├── NotifikasiService.php                   # Helper pembuatan notifikasi in-app untuk mahasiswa
│       ├── PemeriksaanService.php                  # Logika prioritas status, pencatatan kendala, & transaksi pemeriksaan
│       ├── PendaftaranService.php                  # Gatekeeper periode/akun, snapshot paket, & upload PDF privat atomik
│       ├── PerbaikanBerkasService.php              # Versioning unggah ulang berkas & transisi otomatis ke Diproses
│       ├── PeriodeService.php                      # Validasi anti-overlap tanggal, buka/tutup manual, & sync otomatis
│       └── ZipExportService.php                    # Pembuatan arsip .zip berisi versi terbaru berkas per mahasiswa
├── bootstrap/
│   ├── app.php                                     # Konfigurasi routing, middleware (aktif, role, mahasiswa.aktif), & redirectUsersTo
│   ├── cache/                                      # Cache bootstrap Laravel
│   └── providers.php                               # Daftar service provider aplikasi
├── config/                                         # File konfigurasi Laravel (app, auth, database, filesystems, session, dll.)
├── database/
│   ├── database.sqlite                             # Basis data SQLite lokal (default .env)
│   ├── factories/
│   │   └── UserFactory.php                         # Factory akun sipas_users untuk kebutuhan testing
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php # Tabel bawaan password_reset_tokens & sessions
│   │   ├── 0001_01_01_000001_create_cache_table.php # Tabel cache database
│   │   ├── 0001_01_01_000002_create_jobs_table.php  # Tabel queue jobs
│   │   ├── 2026_12_03_000001_create_sipas_users_table.php
│   │   ├── 2026_12_03_000002_create_sipas_status_table.php
│   │   ├── 2026_12_03_000003_create_sipas_paket_sidang_table.php
│   │   ├── 2026_12_03_000004_create_sipas_periode_pendaftaran_table.php
│   │   ├── 2026_12_03_000005_create_sipas_mahasiswa_table.php
│   │   ├── 2026_12_03_000006_create_sipas_riwayat_periode_table.php
│   │   ├── 2026_12_03_000007_create_sipas_pendaftaran_table.php
│   │   ├── 2026_12_03_000008_create_sipas_berkas_table.php
│   │   ├── 2026_12_03_000009_create_sipas_catatan_table.php
│   │   ├── 2026_12_03_000010_create_sipas_riwayat_status_table.php
│   │   ├── 2026_12_03_000011_create_sipas_notifikasi_table.php
│   │   ├── 2026_12_03_000012_create_sipas_log_aktivitas_table.php
│   │   └── 2026_12_03_000013_create_sipas_landing_page_content_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php                      # Orkestrator seluruh seeder awal SIPAS
│       ├── LandingPageContentSeeder.php            # Seeder 14 konten teks awal Landing Page
│       ├── PaketSidangSeeder.php                   # Seeder 3 paket materi Komprehensif awal
│       ├── StatusSeeder.php                        # Seeder 4 master status pengajuan
│       └── SuperAdminSeeder.php                    # Provisioning akun Super Admin awal
├── public/
│   ├── build/                                      # Hasil kompilasi aset produksi Vite (manifest & CSS/JS terkompilasi)
│   ├── images/
│   │   ├── campus-bg.jpg                           # Foto latar belakang gedung kampus untuk Landing & Auth
│   │   └── logo-gunadarma.png                      # Logo Universitas Gunadarma transparan
│   ├── favicon.ico
│   ├── index.php                                   # Entry point HTTP aplikasi Laravel
│   └── robots.txt
├── resources/
│   ├── css/
│   │   └── app.css                                 # Entry CSS Tailwind v4 & komponen utilitas SIPAS (.sipas-*)
│   ├── js/
│   │   └── app.js                                  # Interaksi UI ringan (toggle password, drawer sidebar, menu akun)
│   └── views/
│       ├── admin/                                  # Tampilan portal Admin & Super Admin
│       │   ├── pengajuan/
│       │   │   ├── index.blade.php                 # Daftar pengajuan sidang dengan pencarian, filter, & paginasi
│       │   │   └── show.blade.php                  # Detail & formulir pemeriksaan berkas, SIA, kategori, & catatan
│       │   ├── registrasi/
│       │   │   ├── index.blade.php                 # Daftar akun pendaftar mahasiswa
│       │   │   └── show.blade.php                  # Detail pencocokan data SIA & verifikasi registrasi (Aktif/Ditolak)
│       │   ├── dashboard.blade.php                 # Dashboard monitoring KPI, grafik angkatan, & grafik kategori kendala
│       │   ├── kelola-website.blade.php            # Pengelolaan konten teks Landing Page & info periode aktif
│       │   ├── laporan.blade.php                   # Rekap laporan pendaftaran & unduh arsip berkas ZIP
│       │   └── profil.blade.php                    # Profil read-only Admin & Super Admin
│       ├── auth/                                   # Tampilan autentikasi & registrasi mandiri mahasiswa
│       │   ├── akun-berhasil.blade.php             # Halaman konfirmasi setelah registrasi mahasiswa berhasil
│       │   ├── login.blade.php                     # Form login internal email & kata sandi
│       │   └── registrasi-mahasiswa.blade.php      # Form registrasi mandiri khusus Mahasiswa (UI-33)
│       ├── components/
│       │   ├── brand-logo.blade.php                # Komponen logo SIPAS Universitas Gunadarma
│       │   └── status-badge.blade.php              # Komponen badge warna status pengajuan, berkas, akun, & periode
│       ├── layouts/
│       │   ├── app.blade.php                       # Layout utama portal (sidebar dinamis per role, topbar, flash alert)
│       │   ├── auth.blade.php                      # Layout 2-kolom untuk Login & Registrasi
│       │   └── guest.blade.php                     # Layout publik untuk Landing Page
│       ├── mahasiswa/                              # Tampilan portal Mahasiswa
│       │   ├── pengajuan/
│       │   │   ├── create.blade.php                # Wizard 5 langkah pendaftaran sidang & unggah berkas PDF
│       │   │   └── index.blade.php                 # Daftar pengajuan sidang milik mahasiswa
│       │   ├── dashboard.blade.php                 # Dashboard ringkasan pengajuan terakhir & timeline status
│       │   ├── detail-pengajuan.blade.php          # Detail pengajuan, catatan pemeriksaan, riwayat versi, & unggah ulang PDF
│       │   ├── notifikasi.blade.php                # Daftar notifikasi in-app & tombol tandai dibaca
│       │   ├── profil.blade.php                    # Profil read-only Mahasiswa
│       │   ├── riwayat.blade.php                   # Tabel riwayat pengajuan mahasiswa
│       │   └── status-verifikasi.blade.php         # Halaman status akun Menunggu Verifikasi / Ditolak
│       ├── super-admin/                            # Tampilan fitur eksklusif Super Admin
│       │   ├── manajemen-admin.blade.php           # Manajemen akun Admin (+ Tambah Admin, ubah, aktif/nonaktif)
│       │   ├── paket-komprehensif.blade.php        # Pengelolaan materi 3 paket ujian Komprehensif
│       │   └── periode.blade.php                   # Pengelolaan jadwal periode pendaftaran, buka/tutup, & riwayat periode
│       ├── landing.blade.php                       # Landing Page publik & pencarian status pengajuan terbatas
│       └── welcome.blade.php                       # View default bawaan Laravel
├── routes/
│   ├── console.php                                 # Penjadwalan task scheduler sipas:sync-periode (setiap jam WIB)
│   └── web.php                                     # Definisi seluruh endpoint publik, Mahasiswa, Admin, & Super Admin
├── storage/
│   ├── app/
│   │   ├── private/                                # Penyimpanan privat berkas PDF (sipas_berkas/) & ekspor sementara
│   │   └── public/
│   ├── framework/                                  # Cache, sessions, & compiled views (dikecualikan)
│   └── logs/                                       # Log aplikasi Laravel
├── tests/
│   ├── Feature/
│   │   ├── ExampleTest.php                         # Smoke test halaman utama
│   │   ├── Fase2AuthAndPublicTest.php              # Feature test landing, pencarian publik, login/logout, registrasi, verifikasi, profil
│   │   ├── Fase3SubmissionAndReviewTest.php        # Feature test pengajuan sidang, policy unduh, pemeriksaan, & perbaikan berkas
│   │   ├── Fase4ManagementAndUtilityTest.php       # Feature test manajemen admin, paket, periode/scheduler, notifikasi, laporan/ZIP
│   │   └── Fase5EndToEndVerificationTest.php       # Feature test filter pengajuan, prioritas kendala, & skenario end-to-end
│   ├── Unit/
│   │   └── ExampleTest.php                         # Unit test dasar
│   └── TestCase.php                                # Base TestCase PHPUnit
├── node_modules/                                   # Dependensi Node.js (dikecualikan)
├── vendor/                                         # Dependensi Composer PHP (dikecualikan)
├── .git/                                           # Metadata repositori Git (dikecualikan)
├── .env.example                                    # Template konfigurasi environment
├── artisan                                         # CLI Artisan Laravel
├── composer.json                                   # Manifest dependensi & script Composer
├── package.json                                    # Manifest dependensi & script Vite/Tailwind
├── phpunit.xml                                     # Konfigurasi environment & suite PHPUnit
├── PRD.md                                          # Product Requirements Document (Single Source of Truth Backend)
├── README.md                                       # Dokumentasi proyek & struktur direktori ini
└── vite.config.js                                  # Konfigurasi bundler Vite
```

---

## Pengujian & Kualitas Kode

Jalankan perintah berikut untuk memastikan seluruh test suite dan standar format kode tetap lolos:

```bash
php artisan test
./vendor/bin/pint --test
```
