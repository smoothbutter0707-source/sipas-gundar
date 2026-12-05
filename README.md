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
├── app/
│   ├── Console/
│   │   └── Commands/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   └── Services/
├── bootstrap/
│   ├── app.php
│   └── providers.php
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   ├── seeders/
│   └── database.sqlite
├── public/
│   ├── build/
│   ├── images/
│   └── index.php
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── admin/
│       ├── auth/
│       ├── components/
│       ├── layouts/
│       ├── mahasiswa/
│       └── super-admin/
├── routes/
│   ├── console.php
│   └── web.php
├── storage/
│   ├── app/
│   └── logs/
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── TestCase.php
├── .env.example
├── artisan
├── composer.json
├── package.json
├── phpunit.xml
├── PRD.md
├── README.md
└── vite.config.js
```

---

## Pengujian & Kualitas Kode

Jalankan perintah berikut untuk memastikan seluruh test suite dan standar format kode tetap lolos:

```bash
php artisan test
./vendor/bin/pint --test
```
