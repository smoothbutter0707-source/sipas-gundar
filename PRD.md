# Product Requirements Document (PRD) — Backend Laravel
## SIPAS: Sistem Informasi Pendaftaran Sidang Sarjana

**Klien:** Program Studi Sistem Informasi, Fakultas Ilmu Komputer dan Teknologi Informasi (FIKTI), Universitas Gunadarma  
**Target Penggunaan Dokumen:** Referensi tunggal (*Single Source of Truth*) untuk pengembangan **Backend Laravel** di Antigravity (terintegrasi dengan Frontend Laravel Blade + Tailwind CSS yang sudah tersedia).  
**Sumber Dokumen:** *Requirement Document & Perencanaan Proyek (v4.0)*, *Software Requirements Specification / SRS (v3.0)*, dan *Software Design Description / SDD*.

---

## 1. Ringkasan Eksekutif & Konteks Proyek

### 1.1 Latar Belakang & Tujuan
**SIPAS (Sistem Informasi Pendaftaran Sidang Sarjana)** adalah aplikasi web terpusat untuk mengelola seluruh proses administrasi pendaftaran sidang sarjana pada Program Studi Sistem Informasi Universitas Gunadarma. Sistem ini menggantikan proses sebelumnya yang terpisah-pisah (Google Form untuk pengumpulan data/berkas dan OneDrive melalui website FIKTI untuk pengumuman hasil pemeriksaan), dengan tetap mempertahankan **Sistem Informasi Akademik (SIA)** sebagai acuan pemeriksaan manual di luar sistem.

Karena bagian **frontend (Laravel Blade + Tailwind CSS)** sudah dibuat, dokumen ini berfokus pada spesifikasi lengkap **backend Laravel + MySQL** meliputi: skema basis data, relasi model, autentikasi internal & otorisasi berbasis peran (RBAC), aturan bisnis inti, validasi server-side, pengelolaan berkas privat, otomasi jadwal periode, notifikasi in-app, dashboard monitoring, pelaporan, serta ekspor arsip ZIP.

### 1.2 Batasan Ruang Lingkup (In-Scope vs. Out-of-Scope)

| Kategori | Cakupan |
| :--- | :--- |
| **In-Scope (Wajib Dibangun di Backend)** | Autentikasi internal (email & password), registrasi mandiri mahasiswa + verifikasi manual oleh Admin, RBAC (Guest, Mahasiswa, Admin, Super Admin), pengelolaan periode pendaftaran (otomatis & tutup manual), pengelolaan 3 paket materi Komprehensif, pengelolaan konten teks Landing Page, pengajuan sidang (Reguler/Transfer & Skripsi/Komprehensif), unggah & perbaikan berkas PDF (maks. 10 MB) dengan versioning, pemeriksaan dokumen per berkas & pencatatan kendala/catatan, riwayat perubahan status & pembaruan berkas, notifikasi in-app, dashboard monitoring, laporan + ekspor arsip ZIP per angkatan, manajemen akun Admin, dan halaman profil read-only. |
| **Out-of-Scope (Dilarang Dibangun / Tidak Termasuk)** | Aplikasi mobile (Android/iOS), integrasi API langsung dengan SIA atau database master NPM, integrasi OAuth Microsoft/Google Workspace, integrasi Google Form/OneDrive, pemeriksaan kelengkapan berkas/nilai akademik secara otomatis, transaksi pembayaran/pelunasan cicilan online, notifikasi otomatis via SMS/WhatsApp, penjadwalan/pelaksanaan/penilaian sidang, serta perubahan desain/tata letak/logo Landing Page dari admin panel. |

---

## 2. Arsitektur & Tech Stack Backend

- **Pola Arsitektur:** 3-Tier Architecture dengan pola **MVC (Model-View-Controller)** menggunakan **Laravel (PHP)** + lapisan *Service* dan *Form Request* agar modular dan mudah dipelihara (`NFR-14`).
- **Frontend (Sudah Ada):** Laravel Blade + Tailwind CSS.
- **DBMS:** MySQL.
- **Autentikasi & Keamanan:** Autentikasi internal berbasis session Laravel (`email` & `password` di-hash menggunakan Bcrypt/Argon2), proteksi CSRF, dan Laravel Middleware untuk validasi `role`, `status_verifikasi`, serta status keaktifan akun (`NFR-03`, `NFR-04`).
- **Penyimpanan Berkas Privat:** Semua file PDF persyaratan wajib disimpan pada disk privat (`storage/app/private/sipas_berkas/...`), **bukan** di folder `public/`, dan hanya dapat diunduh melalui controller terotorisasi (`NFR-05`).
- **Otomatisasi Periode:** Laravel Task Scheduler (`Console/Commands`) yang berjalan berkala untuk membuka dan menutup periode pendaftaran secara otomatis berdasarkan tanggal (`FR-43`).
- **Ekspor Arsip ZIP:** Menggunakan ekstensi PHP `ZipArchive` untuk menyusun folder terpisah per mahasiswa dalam satu file `.zip` (`FR-34`).

---

## 3. Peran Pengguna (Roles) & Matriks Hak Akses (RBAC)

Hak akses ditentukan sepenuhnya oleh kolom `sipas_user_role`, `sipas_user_status_verifikasi`, dan `sipas_user_aktif` di tabel `sipas_users` (bukan berdasarkan domain email).

| Peran (`role`) | Mekanisme Pembuatan Akun | Batasan & Kewenangan Utama |
| :--- | :--- | :--- |
| **Guest** | Tanpa login | Mengakses Landing Page (`UI-01`) dan mencari status pengajuan berdasarkan Nama atau NPM (`UI-31`). Hasil pencarian **dibatasi ketat** hanya menampilkan: **Nama Mahasiswa, NPM, dan Status Pengajuan**. |
| **Mahasiswa** | Registrasi mandiri (`UI-33`) menggunakan email pribadi + password | Status awal: `Menunggu Verifikasi`. Mahasiswa berstatus `Menunggu Verifikasi` atau `Ditolak` tetap bisa login untuk melihat status verifikasi akunnya (`UI-34`), tetapi **diblokir** dari pengajuan sidang. Hanya akun berstatus `Aktif` yang dapat mengajukan sidang baru (saat ada periode `Dibuka`), mengunggah/memperbaiki berkas, melihat detail/riwayat pengajuan **miliknya sendiri**, melihat notifikasi, dan melihat profil read-only. |
| **Admin** (Staf Prodi) | Ditambahkan oleh Super Admin (`UI-29`) | Hanya dapat login jika `sipas_user_aktif = true`. Dapat memverifikasi registrasi mahasiswa (`Aktif`/`Ditolak`), mengelola daftar pengajuan, memeriksa berkas & persyaratan akademik (manual mengacu SIA), menetapkan kategori kendala/catatan/status, melihat riwayat, mengakses dashboard & laporan, mengekspor berkas ZIP, mengelola konten teks Landing Page (`UI-37`), dan melihat profil read-only. |
| **Super Admin** (Kaprodi/Sekprodi) | Provisioning awal via Database Seeder | Memiliki seluruh hak akses operasional **Admin**, ditambah kewenangan eksklusif: Manajemen Akun Admin (`UI-29`), Pengelolaan Paket Materi Komprehensif (`UI-32`), dan Pengelolaan Periode Pendaftaran (`UI-36`). |

---

## 4. Desain Basis Data (13 Tabel Inti)

Struktur basis data berikut mengacu langsung pada Kamus Data SDD (Bagian 4.2, Tabel 4–17).

### 4.1 Daftar Tabel & Struktur Kolom

#### 1. `sipas_users`
Menyimpan seluruh akun pengguna (Mahasiswa, Admin, Super Admin).

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_user_id` | `BIGINT UNSIGNED` / `INT` | PK, Auto Increment |
| `sipas_user_nama` | `VARCHAR(50)` | NOT NULL — Nama lengkap / nama tampilan |
| `sipas_user_email` | `VARCHAR(100)` | NOT NULL, UNIQUE — Email login |
| `sipas_user_password` | `VARCHAR(255)` | NOT NULL — Password hash (`Hash::make`) |
| `sipas_user_role` | `VARCHAR(20)` | NOT NULL — Nilai: `Mahasiswa`, `Admin`, `Super Admin` |
| `sipas_user_status_verifikasi` | `VARCHAR(20)` | NOT NULL, DEFAULT `'Menunggu Verifikasi'` — Nilai: `Menunggu Verifikasi`, `Aktif`, `Ditolak` (untuk Admin/Super Admin langsung `Aktif`) |
| `sipas_user_aktif` | `BOOLEAN` | NOT NULL, DEFAULT `true` — Status aktif akses SIPAS (untuk nonaktifkan akun Admin) |
| `created_at` | `TIMESTAMP` | Nullable |
| `updated_at` | `TIMESTAMP` | Nullable |

#### 2. `sipas_mahasiswa`
Menyimpan profil akademik mahasiswa (relasi 1:1 dengan `sipas_users`).

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_mahasiswa_id` | `INT` | PK, Auto Increment |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, UNIQUE, NOT NULL |
| `sipas_mahasiswa_npm` | `VARCHAR(15)` | NOT NULL, UNIQUE — Nomor Pokok Mahasiswa |
| `sipas_mahasiswa_no_wa` | `VARCHAR(15)` | NULLABLE — Nomor WhatsApp kontak mahasiswa |
| `sipas_mahasiswa_angkatan` | `YEAR` | NOT NULL — Tahun angkatan (mis. `2021`, `2022`, `2023`) |
| `created_at` | `TIMESTAMP` | Nullable |
| `updated_at` | `TIMESTAMP` | Nullable |

#### 3. `sipas_paket_sidang`
Menyimpan 3 paket materi ujian Komprehensif.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_paket_id` | `INT` | PK, Auto Increment |
| `sipas_paket_nama` | `VARCHAR(50)` | NOT NULL — `Paket 1`, `Paket 2`, `Paket 3` |
| `sipas_paket_materi` | `JSON` | NOT NULL — Array tepat 3 string nama mata kuliah |
| `sipas_paket_aktif` | `BOOLEAN` | NOT NULL, DEFAULT `true` |

#### 4. `sipas_status`
Tabel referensi status pengajuan sidang.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_status_id` | `INT` | PK, Auto Increment |
| `sipas_status_nama` | `VARCHAR(30)` | NOT NULL, UNIQUE — `Menunggu`, `Diproses`, `Perlu Perbaikan`, `Selesai` |

#### 5. `sipas_periode_pendaftaran`
Menyimpan jadwal periode pendaftaran sidang yang dikelola Super Admin.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_periode_id` | `INT` | PK, Auto Increment |
| `sipas_periode_nama` | `VARCHAR(50)` | NOT NULL — Nama periode (mis. `Periode PTA 2026/2027`) |
| `sipas_periode_tanggal_mulai` | `DATE` | NOT NULL |
| `sipas_periode_tanggal_akhir` | `DATE` | NOT NULL |
| `sipas_periode_status` | `VARCHAR(20)` | NOT NULL, DEFAULT `'Belum Dibuka'` — Nilai: `Belum Dibuka`, `Dibuka`, `Ditutup` |
| `sipas_periode_ditutup_manual` | `BOOLEAN` | NOT NULL, DEFAULT `false` — Penanda penutupan manual oleh Super Admin |
| `created_at` | `TIMESTAMP` | Nullable |
| `updated_at` | `TIMESTAMP` | Nullable |

#### 6. `sipas_riwayat_periode`
Audit trail setiap perubahan status periode (otomatis oleh sistem maupun manual oleh Super Admin).

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_riwayat_periode_id` | `INT` | PK, Auto Increment |
| `sipas_periode_id` | `INT` | FK → `sipas_periode_pendaftaran.sipas_periode_id`, NOT NULL |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NULLABLE (NULL jika perubahan otomatis oleh scheduler) |
| `sipas_riwayat_periode_sebelumnya` | `VARCHAR(20)` | NOT NULL |
| `sipas_riwayat_periode_status_baru` | `VARCHAR(20)` | NOT NULL |
| `sipas_riwayat_periode_keterangan` | `VARCHAR(50)` | NOT NULL — Mis. `Dibuka otomatis`, `Ditutup manual oleh Super Admin` |
| `sipas_riwayat_periode_tanggal` | `TIMESTAMP` | NOT NULL |

#### 7. `sipas_pendaftaran`
Tabel transaksi utama pengajuan pendaftaran sidang mahasiswa.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_pendaftaran_id` | `INT` | PK, Auto Increment |
| `sipas_mahasiswa_id` | `INT` | FK → `sipas_mahasiswa.sipas_mahasiswa_id`, NOT NULL |
| `sipas_periode_id` | `INT` | FK → `sipas_periode_pendaftaran.sipas_periode_id`, NOT NULL |
| `sipas_paket_id` | `INT` | FK → `sipas_paket_sidang.sipas_paket_id`, NULLABLE (wajib jika `Komprehensif`) |
| `sipas_status_id` | `INT` | FK → `sipas_status.sipas_status_id`, NOT NULL |
| `sipas_pendaftaran_diubah_oleh` | `INT` | FK → `sipas_users.sipas_user_id`, NULLABLE |
| `sipas_pendaftaran_jalur` | `VARCHAR(20)` | NOT NULL — Nilai: `Reguler`, `Transfer` |
| `sipas_pendaftaran_kategori_sidang` | `VARCHAR(20)` | NOT NULL — Nilai: `Skripsi`, `Komprehensif` |
| `sipas_pendaftaran_judul` | `VARCHAR(255)` | NULLABLE (wajib jika `Skripsi`) |
| `sipas_pendaftaran_dosen_pembimbing` | `VARCHAR(50)` | NULLABLE (wajib jika `Skripsi`) |
| `sipas_pendaftaran_dosen_pi` | `VARCHAR(50)` | NULLABLE (wajib jika jalur `Transfer`) |
| `sipas_pendaftaran_paket_snapshot` | `JSON` | NULLABLE — Salinan `{nama, materi: [...]}` saat mendaftar agar perubahan paket di masa depan tidak memengaruhi pengajuan lama |
| `sipas_pendaftaran_tanggal_daftar` | `TIMESTAMP` | NOT NULL |
| `sipas_pendaftaran_diubah_pada` | `TIMESTAMP` | NOT NULL — Diperbarui otomatis saat perubahan status atau unggah ulang berkas |

#### 8. `sipas_berkas`
Menyimpan dokumen persyaratan yang diunggah mahasiswa beserta riwayat versinya (`v1`, `v2`, dst.).

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_berkas_id` | `INT` | PK, Auto Increment |
| `sipas_pendaftaran_id` | `INT` | FK → `sipas_pendaftaran.sipas_pendaftaran_id`, NOT NULL |
| `sipas_berkas_jenis` | `VARCHAR(50)` | NOT NULL — Contoh: `KRS`, `Sertifikat Workshop`, `Sertifikat Kursus`, `Manual Book`, `Poster`, `Lembar Pengesahan Penyetaraan PI`, `Ijazah Transfer Luar`, `Konversi Nilai`, `Transkrip D3` |
| `sipas_berkas_nama_file` | `VARCHAR(100)` | NOT NULL — Nama file asli/tersimpan |
| `sipas_berkas_file_path` | `VARCHAR(255)` | NOT NULL — Path relatif di private storage |
| `sipas_berkas_versi` | `INT` | NOT NULL, DEFAULT `1` — Bertambah otomatis (+1) setiap mahasiswa mengunggah ulang jenis berkas yang sama |
| `sipas_berkas_hasil` | `VARCHAR(20)` | NOT NULL, DEFAULT `'Belum Diperiksa'` — Nilai: `Belum Diperiksa`, `Lengkap`, `Tidak Lengkap` |
| `sipas_berkas_tanggal_upload` | `TIMESTAMP` | NOT NULL |

#### 9. `sipas_catatan`
Menyimpan hasil pemeriksaan kategori kendala, catatan pemeriksaan, tindak lanjut, dan visibilitas.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_catatan_id` | `INT` | PK, Auto Increment |
| `sipas_pendaftaran_id` | `INT` | FK → `sipas_pendaftaran.sipas_pendaftaran_id`, NOT NULL |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NOT NULL — Petugas pencatat |
| `sipas_catatan_kategori` | `VARCHAR(20)` | NOT NULL — Nilai: `Terpenuhi`, `Kendala Berkas`, `Cicilan`, `Kendala Nilai` |
| `sipas_catatan_isi` | `TEXT` | NULLABLE (wajib jika ada kendala, opsional jika `Terpenuhi`) |
| `sipas_catatan_tindak_lanjut` | `TEXT` | NULLABLE — Arahan perbaikan untuk mahasiswa |
| `sipas_catatan_tampil_ke_mahasiswa` | `BOOLEAN` | NOT NULL, DEFAULT `true` — Toggle publik (mahasiswa) vs internal admin |
| `sipas_catatan_tanggal` | `TIMESTAMP` | NOT NULL |

#### 10. `sipas_riwayat_status`
Menyimpan kronologi perubahan status pengajuan.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_riwayat_id` | `INT` | PK, Auto Increment |
| `sipas_pendaftaran_id` | `INT` | FK → `sipas_pendaftaran.sipas_pendaftaran_id`, NOT NULL |
| `sipas_status_lama_id` | `INT` | FK → `sipas_status.sipas_status_id`, NULLABLE (NULL saat status awal dibuat) |
| `sipas_status_baru_id` | `INT` | FK → `sipas_status.sipas_status_id`, NOT NULL |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NOT NULL — Aktor pengubah (Mahasiswa saat daftar/revisi atau Admin/Super Admin) |
| `sipas_riwayat_waktu` | `TIMESTAMP` | NOT NULL |

#### 11. `sipas_notifikasi`
Notifikasi in-app untuk mahasiswa.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_notifikasi_id` | `INT` | PK, Auto Increment |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NOT NULL |
| `sipas_notifikasi_pesan` | `VARCHAR(255)` | NOT NULL |
| `sipas_notifikasi_sudah_dibaca` | `BOOLEAN` | NOT NULL, DEFAULT `false` |
| `sipas_notifikasi_tanggal` | `TIMESTAMP` | NOT NULL |

#### 12. `sipas_log_aktivitas`
Audit log aktivitas penting pengguna dalam sistem.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_log_id` | `INT` | PK, Auto Increment |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NOT NULL |
| `sipas_log_aksi` | `VARCHAR(255)` | NOT NULL |
| `sipas_log_waktu` | `TIMESTAMP` | NOT NULL |

#### 13. `sipas_landing_page_content`
Menyimpan konten teks dinamis Landing Page yang dapat diperbarui oleh Admin/Super Admin.

| Kolom | Tipe Data | Constraint & Keterangan |
| :--- | :--- | :--- |
| `sipas_landing_content_id` | `INT` | PK, Auto Increment |
| `sipas_landing_content_key` | `VARCHAR(30)` | NOT NULL, UNIQUE — Kode unik slot konten |
| `sipas_landing_content_judul` | `VARCHAR(100)` | NULLABLE |
| `sipas_landing_content_isi` | `TEXT` | NOT NULL |
| `sipas_user_id` | `INT` | FK → `sipas_users.sipas_user_id`, NULLABLE |
| `created_at` | `TIMESTAMP` | Nullable |
| `updated_at` | `TIMESTAMP` | Nullable |

### 4.2 Catatan Penyelarasan Kolom Pendukung UI (SDD Section 5)
Untuk mendukung penuh detail yang tampil pada mockup frontend di SDD tanpa merusak 13 tabel inti di atas, tambahkan kolom opsional/accessor berikut pada migrasi bila frontend membutuhkannya:
- **Nomor Pengajuan & Nomor Registrasi (`UI-12`, `UI-15`, `UI-35`):** Dapat digenerate secara dinamis melalui Model Accessor (contoh: `SIPAS-{YYYY}-{padded_id}` dari `sipas_pendaftaran_id` dan `REG-{YYYY}-{padded_id}` dari `sipas_user_id`) atau disimpan di kolom `kode_pengajuan`.
- **Catatan per Berkas (`UI-21`) & Ukuran File (`UI-13`, `UI-16`):** Disarankan menambah kolom nullable `sipas_berkas_catatan` (`TEXT`) dan `sipas_berkas_ukuran` (`INT`, dalam bytes) pada `sipas_berkas` agar alasan berkas `Tidak Lengkap` dan ukuran berkas tampil langsung di UI.
- **Pencocokan SIA saat Verifikasi Registrasi (`UI-35`):** Disarankan menambah kolom nullable `sipas_user_catatan_verifikasi` (`TEXT`) pada `sipas_users` untuk menyimpan ringkasan "Catatan Otomatis" hasil pencocokan Nama, NPM, Angkatan, dan Status Mahasiswa di SIA.
- **Tautan Notifikasi (`UI-26`):** Disarankan menambah kolom nullable `sipas_pendaftaran_id` (`INT`, FK) dan `sipas_notifikasi_judul` (`VARCHAR(100)`) pada `sipas_notifikasi` untuk mendukung tombol "Buka Pengajuan" di UI-26.
- **Pesan Saat Pendaftaran Ditutup (`UI-36`):** Dapat disimpan sebagai salah satu key di `sipas_landing_page_content` (mis. `pesan_periode_ditutup`) atau kolom nullable di `sipas_periode_pendaftaran`.

### 4.3 Ringkasan 17 Relasi Eloquent (SDD Tabel 17)
1. `User` `hasOne` `Mahasiswa` (1:1)
2. `User` `hasMany` `Pendaftaran` via `sipas_pendaftaran_diubah_oleh` (1:M)
3. `Mahasiswa` `hasMany` `Pendaftaran` (1:M)
4. `PaketSidang` `hasMany` `Pendaftaran` (1:M)
5. `Status` `hasMany` `Pendaftaran` (1:M)
6. `Pendaftaran` `hasMany` `Berkas` (1:M)
7. `Pendaftaran` `hasMany` `Catatan` (1:M)
8. `User` `hasMany` `Catatan` (1:M)
9. `Pendaftaran` `hasMany` `RiwayatStatus` (1:M)
10. `Status` `hasMany` `RiwayatStatus` via `sipas_status_lama_id` dan `sipas_status_baru_id` (1:M)
11. `User` `hasMany` `RiwayatStatus` (1:M)
12. `User` `hasMany` `Notifikasi` (1:M)
13. `User` `hasMany` `LogAktivitas` (1:M)
14. `PeriodePendaftaran` `hasMany` `Pendaftaran` (1:M)
15. `PeriodePendaftaran` `hasMany` `RiwayatPeriode` (1:M)
16. `User` `hasMany` `RiwayatPeriode` (1:M)
17. `User` `hasMany` `LandingPageContent` (1:M)

### 4.4 Data Awal Wajib (Database Seeders)
1. **Super Admin Provisioning:** 1 akun Super Admin aktif (`sipas_user_role = 'Super Admin'`, `sipas_user_status_verifikasi = 'Aktif'`, `sipas_user_aktif = true`).
2. **Master Status (`sipas_status`):** `Menunggu`, `Diproses`, `Perlu Perbaikan`, `Selesai`.
3. **Konfigurasi Awal Paket Komprehensif (`sipas_paket_sidang` — SRS Tabel 7):**
   - **Paket 1:** `["Desain dan Manajemen Jaringan Komputer", "Sistem Keamanan dan Teknologi Informasi", "Sistem Operasi"]`
   - **Paket 2:** `["Analisis dan Perancangan Sistem Informasi", "Interaksi Manusia dan Komputer", "Sistem Basis Data 2"]`
   - **Paket 3:** `["Pemrograman Berorientasi Objek", "Struktur dan Organisasi Data", "Testing dan Implementasi Sistem"]`
4. **Konten Awal Landing Page (`sipas_landing_page_content`):** Key untuk `label_prodi`, `hero_judul`, `hero_deskripsi`, `hero_cta`, `search_placeholder`, `cara_daftar_header`, `langkah_1` s.d. `langkah_4`, `paket_header`, `footer_kiri`, `footer_kanan`, dan `pesan_periode_ditutup`.

---

## 5. Aturan Bisnis Inti (Core Business Logic)

### 5.1 Registrasi Mandiri & Verifikasi Akun Mahasiswa (`FR-39`, `FR-40`, `FR-41`)
1. Mahasiswa mendaftar dengan: `nama_lengkap`, `npm` (unik), `angkatan`, `email` (email pribadi, unik), dan `password` (minimal 8 karakter).
2. Jika valid, sistem menyimpan ke `sipas_users` (`role = 'Mahasiswa'`, `status_verifikasi = 'Menunggu Verifikasi'`, `aktif = true`) dan `sipas_mahasiswa` dalam satu transaksi DB.
3. Mahasiswa dapat login kapan saja untuk melihat status verifikasi akunnya (`Menunggu Verifikasi`, `Aktif`, atau `Ditolak`).
4. Admin/Super Admin memeriksa identitas secara manual mengacu pada SIA di luar SIPAS, lalu menyetujui (`Aktif`) atau menolak (`Ditolak`). Perubahan dicatat ke `sipas_log_aktivitas`.

### 5.2 Pengelolaan Periode Pendaftaran & Otomatisasi (`FR-42`, `FR-43`, `FR-44`)
1. **Validasi Pembuatan Periode:** `tanggal_akhir >= tanggal_mulai`. Rentang tanggal **tidak boleh bertabrakan** dengan periode lain yang belum ditutup sehingga tidak pernah ada lebih dari 1 periode berstatus `Dibuka` pada waktu yang sama. Status awal periode baru = `Belum Dibuka`.
2. **Otomatisasi Scheduler (`sipas:sync-periode`):**
   - Untuk periode berstatus `Belum Dibuka` dengan `ditutup_manual = false`: jika `today >= tanggal_mulai` dan `today <= tanggal_akhir` DAN tidak ada periode lain yang berstatus `Dibuka`, ubah status menjadi `Dibuka` dan catat di `sipas_riwayat_periode` (`sipas_user_id = NULL`).
   - Untuk periode berstatus `Dibuka`: jika `today > tanggal_akhir`, ubah status menjadi `Ditutup` dan catat di `sipas_riwayat_periode`.
3. **Penutupan Manual:** Super Admin dapat menutup periode `Dibuka` secara manual sebelum `tanggal_akhir` dengan konfirmasi. Set `sipas_periode_status = 'Ditutup'` dan `sipas_periode_ditutup_manual = true`, lalu catat di `sipas_riwayat_periode`. Periode yang ditutup manual **tidak boleh** dibuka kembali secara otomatis oleh scheduler.
4. **Dampak Penutupan:** Penutupan periode hanya memblokir **pengajuan baru**, namun **tidak membatasi** mahasiswa untuk mengunggah ulang/memperbaiki berkas pada pengajuan yang sudah ada (`FR-26`).

### 5.3 Pengajuan Pendaftaran Sidang & Validasi Berkas (`FR-03` – `FR-15`)
1. **Gatekeeper:** Hanya diizinkan jika `user.role === 'Mahasiswa'`, `user.status_verifikasi === 'Aktif'`, dan terdapat tepat 1 periode berstatus `Dibuka`.
2. **Auto-fill Identitas:** Nama, NPM, dan Angkatan diambil langsung dari akun yang login (`sipas_users` + `sipas_mahasiswa`).
3. **Persyaratan Dinamis:**
   - **Berkas Umum (Wajib untuk semua):** `KRS`, `Sertifikat Workshop`, `Sertifikat Kursus`.
   - **Tambahan Jalur `Transfer`:** Wajib mengisi `sipas_pendaftaran_dosen_pi` dan mengunggah `Lembar Pengesahan Penyetaraan PI`, `Ijazah Transfer Luar`, `Konversi Nilai`, `Transkrip D3`.
   - **Tambahan Jenis `Skripsi`:** Wajib mengisi `sipas_pendaftaran_dosen_pembimbing` & `sipas_pendaftaran_judul`, serta mengunggah `Manual Book` dan `Poster`.
   - **Tambahan Jenis `Komprehensif`:** Wajib memilih 1 dari 3 paket aktif di `sipas_paket_sidang`. Backend wajib menyalin nama paket dan daftar 3 materinya ke kolom JSON `sipas_pendaftaran_paket_snapshot`.
4. **Validasi File Server-Side (`FR-11`, `NFR-06`):** Setiap dokumen wajib berformat `PDF` (`mimes:pdf|mimetypes:application/pdf`) dengan ukuran maksimal **10 MB** (`max:10240`).
5. **Atomisitas & Status Awal (`NFR-02`, `FR-14`, `FR-15`):** Bungkus penyimpanan ke `sipas_pendaftaran`, `sipas_berkas`, `sipas_riwayat_status`, dan penyimpanan file dalam `DB::transaction`. Jika terjadi kegagalan, rollback DB dan hapus file terunggah. Status awal pengajuan = `Menunggu`; status awal setiap berkas = `Belum Diperiksa` dengan `sipas_berkas_versi = 1`.

### 5.4 Pemeriksaan, Kategori Kendala, & Prioritas Status (`FR-18` – `FR-25`)
1. **Mulai Pemeriksaan:** Admin/Super Admin menetapkan status pengajuan menjadi `Diproses` secara manual saat mulai memeriksa.
2. **Pemeriksaan per Dokumen (`FR-19`, `FR-20`):** Setiap dokumen pada pengajuan dapat ditetapkan secara independen: `Belum Diperiksa`, `Lengkap`, atau `Tidak Lengkap`.
3. **Pemeriksaan Akademik Manual (`FR-21`):** Petugas mengecek SIA secara manual di luar SIPAS dan mencatat hasilnya di sistem.
4. **Kategori Kendala & Urutan Prioritas Status (`FR-22`, `FR-24`):** Sistem mendukung pencatatan satu atau lebih kategori kendala (`Persyaratan Terpenuhi`, `Kendala Berkas`, `Kendala Cicilan`, `Kendala Nilai`). Penetapan status pengajuan mengikuti prioritas berikut:
   - **Prioritas 1 → `Perlu Perbaikan`:** Jika terdapat `Kendala Berkas` ATAU `Kendala Cicilan` (termasuk jika juga disertai `Kendala Nilai`).
   - **Prioritas 2 → `Diproses`:** Jika **hanya** terdapat `Kendala Nilai` (tanpa kendala berkas atau cicilan).
   - **Prioritas 3 → `Selesai`:** Jika seluruh persyaratan terpenuhi tanpa kendala (`Persyaratan Terpenuhi`).
5. **Validasi Catatan (`FR-23`):** Kolom catatan **wajib diisi** apabila terdapat minimal satu kendala (`Kendala Berkas`, `Cicilan`, atau `Kendala Nilai`). Jika `Persyaratan Terpenuhi`, catatan bersifat **opsional**. Setiap catatan menyimpan `sipas_user_id`, timestamp, arahan tindak lanjut, dan flag `sipas_catatan_tampil_ke_mahasiswa`.
6. **Audit Trail & Notifikasi:** Setiap perubahan status wajib mencatat baris baru di `sipas_riwayat_status`, memperbarui `sipas_pendaftaran_diubah_oleh` & `sipas_pendaftaran_diubah_pada`, serta membuat notifikasi di `sipas_notifikasi` untuk mahasiswa terkait (`FR-25`, `FR-31`).

### 5.5 Perbaikan & Unggah Ulang Berkas (`FR-26` – `FR-29`)
1. Mahasiswa mengunggah ulang dokumen yang ditandai `Tidak Lengkap` langsung pada pengajuan yang sama (tetap diizinkan meski periode sudah `Ditutup`).
2. Validasi server-side tetap berlaku (PDF, maks. 10 MB).
3. **Versioning:** Insert baris baru di `sipas_berkas` (atau simpan histori versi) dengan `sipas_berkas_versi = versi_sebelumnya + 1` dan `sipas_berkas_tanggal_upload = now()`.
4. **Auto-Status ke `Diproses` (`FR-28`):** Setelah unggah ulang berhasil, backend otomatis mengubah status pengajuan menjadi `Diproses` (bukan `Menunggu`), mencatatnya ke `sipas_riwayat_status`, memperbarui `sipas_pendaftaran_diubah_pada`, **tanpa menghapus/mengubah** status pemeriksaan berkas sebelumnya (`Tidak Lengkap`) sampai petugas memeriksa ulang.

---

## 6. Spesifikasi 15 Modul & Pemetaan Functional Requirements

| No | Modul | Kode FR & MoSCoW | Aktor | Ringkasan Tanggung Jawab Backend |
| :--- | :--- | :--- | :--- | :--- |
| 1 | **Autentikasi & Hak Akses** | `FR-02` (Must) | Mahasiswa, Admin, Super Admin | Login/logout email & password internal, hashing password, cek `sipas_user_aktif`, redirect sesuai role, proteksi route via middleware. |
| 2 | **Registrasi & Verifikasi Mahasiswa** | `FR-39`, `FR-40`, `FR-41` (Must) | Mahasiswa, Admin, Super Admin | Form registrasi (validasi unik email & NPM), buat akun `Menunggu Verifikasi`, halaman status verifikasi, daftar & aksi Setujui (`Aktif`) / Tolak (`Ditolak`) oleh Admin. |
| 3 | **Landing Page & Pencarian Guest** | `FR-01` (Must), `FR-37` (Should), `FR-45` (Could) | Guest, Admin, Super Admin | Render konten dinamis dari `sipas_landing_page_content` & 3 paket dari `sipas_paket_sidang`. Endpoint pencarian publik (Nama/NPM) yang **hanya** mengembalikan `nama`, `npm`, `status_pengajuan`. CRUD update teks Landing Page (tanpa ubah layout/logo/paket). |
| 4 | **Pengelolaan Periode Pendaftaran** | `FR-42`, `FR-43`, `FR-44` (Could) | Super Admin | CRUD periode, validasi anti-overlap, command scheduler buka/tutup otomatis, endpoint tutup manual dengan konfirmasi, simpan `sipas_riwayat_periode`. |
| 5 | **Paket Materi Komprehensif** | `FR-38` (Should) | Super Admin | Tampilkan & perbarui 3 paket; validasi ketat setiap paket wajib berisi tepat 3 materi tidak kosong; tidak mengubah `paket_snapshot` pengajuan lama. |
| 6 | **Pendaftaran Sidang** | `FR-03` – `FR-15` (Must) | Mahasiswa (`Aktif`) | Cek status akun & periode `Dibuka`, validasi jalur & jenis sidang, validasi PDF ≤ 10 MB, simpan transaksi atomik, set status `Menunggu` & berkas `Belum Diperiksa`. |
| 7 | **Pengelolaan Data Pendaftaran** | `FR-16`, `FR-29` (Must), `FR-17` (Should) | Admin, Super Admin | Daftar pengajuan dengan paginasi, pencarian (Nama/NPM), sorting tanggal, dan filter multi-kriteria: `status`, `angkatan`, `kategori_kendala`, dan `tanggal/waktu pembaruan berkas terakhir`. |
| 8 | **Pemeriksaan & Verifikasi Berkas** | `FR-18` – `FR-23` (Must) | Admin, Super Admin | Tampilkan detail pengajuan & link unduh berkas aman, simpan status per dokumen, simpan pemeriksaan akademik manual, multi-kategori kendala, dan catatan (wajib jika ada kendala) beserta identitas petugas. |
| 9 | **Pengelolaan Status & Riwayat** | `FR-24`, `FR-25`, `FR-30` (Must) | Admin, Super Admin, Mahasiswa | Penetapan status sesuai aturan prioritas, pencatatan otomatis ke `sipas_riwayat_status`, tampilan detail & timeline riwayat (Mahasiswa hanya milik sendiri). |
| 10 | **Perbaikan Berkas** | `FR-26`, `FR-27`, `FR-28` (Must) | Mahasiswa | Upload ulang dokumen `Tidak Lengkap` meski periode ditutup, increment versi berkas, catat timestamp pembaruan, ubah status pengajuan otomatis ke `Diproses`. |
| 11 | **Notifikasi** | `FR-31` (Could) | Mahasiswa | Generate notifikasi otomatis saat status pengajuan berubah atau berkas diperbarui, hitung badge belum dibaca, aksi "Tandai Dibaca", paginasi daftar notifikasi. |
| 12 | **Dashboard Monitoring** | `FR-32` (Should) | Admin, Super Admin | Agregasi statistik: target peserta per angkatan, jumlah pengajuan, total mahasiswa, jumlah memenuhi persyaratan (`Selesai`), jumlah sedang diproses (`Diproses`), distribusi per kategori kendala (data chart donat & batang), tabel ringkasan per angkatan, dan daftar pengajuan terbaru. |
| 13 | **Laporan & Ekspor ZIP** | `FR-33`, `FR-34` (Could) | Admin, Super Admin | Rekap laporan (Nama, NPM, Dosen Pembimbing, Jenis Sidang, Judul Skripsi, Angkatan, Status) + filter angkatan & pencarian. Generate & stream download 1 file `.zip` berisi folder terpisah per mahasiswa (`{NPM}_{Nama}/...`). |
| 14 | **Manajemen Akun Admin** | `FR-35` (Must) | Super Admin | Tambah akun Admin (validasi unik email, set password awal), ubah nama tampilan & email Admin, nonaktifkan/aktifkan kembali hak akses (`sipas_user_aktif`). |
| 15 | **Profil Pengguna** | `FR-36` (Should) | Mahasiswa, Admin, Super Admin | Endpoint read-only profil user login: Nama & Email (+ NPM & Angkatan untuk Mahasiswa; + Role untuk Admin/Super Admin). Tidak menyediakan endpoint edit profil. |

---

## 7. Peta Routes & Arsitektur Kode Laravel yang Direkomendasikan

### 7.1 Struktur Middleware
- `auth` — Memastikan user terautentikasi dan `sipas_user_aktif === true` (jika `false`, paksa logout dengan pesan akun dinonaktifkan).
- `role:Mahasiswa` / `role:Admin,Super Admin` / `role:Super Admin` — Pembatasan akses berbasis `sipas_user_role`.
- `mahasiswa.aktif` — Memastikan `sipas_user_status_verifikasi === 'Aktif'` sebelum mengakses form pengajuan baru.

### 7.2 Daftar Endpoint / Routes Utama (`routes/web.php`)

| Grup / Middleware | Method & URI | Controller@Method | UI / FR Terkait |
| :--- | :--- | :--- | :--- |
| **Publik (Guest)** | `GET /` | `LandingController@index` | `UI-01`, `FR-01` |
| **Publik (Guest)** | `GET /cari-pengajuan` | `LandingController@search` | `UI-31`, `FR-37` |
| **Auth (Guest)** | `GET /login`, `POST /login` | `AuthController@showLogin`, `login` | `UI-02`, `FR-02` |
| **Auth (Guest)** | `GET /registrasi`, `POST /registrasi` | `RegisterController@show`, `store` | `UI-33`, `FR-39`, `FR-40` |
| **Auth (All)** | `POST /logout` | `AuthController@logout` | `FR-02` |
| **Auth (All)** | `GET /profil` | `ProfileController@show` | `UI-30`, `FR-36` |
| **Auth (All)** | `GET /berkas/{berkas}/download` | `BerkasController@download` (via Policy) | `NFR-05` |
| **Mahasiswa** | `GET /mahasiswa/status-verifikasi` | `MahasiswaDashboardController@verificationStatus` | `UI-34`, `FR-40` |
| **Mahasiswa (`aktif`)** | `GET /mahasiswa/dashboard` | `MahasiswaDashboardController@index` | `UI-12`, `FR-30` |
| **Mahasiswa (`aktif`)** | `GET /mahasiswa/pengajuan` | `PendaftaranController@index` | `UI-12`, `FR-30` |
| **Mahasiswa (`aktif`)** | `GET /mahasiswa/pengajuan/create`, `POST /mahasiswa/pengajuan` | `PendaftaranController@create`, `store` | `UI-03`–`UI-11`, `FR-03`–`FR-15` |
| **Mahasiswa (`aktif`)** | `GET /mahasiswa/pengajuan/{pendaftaran}` | `PendaftaranController@show` | `UI-13`, `UI-20`, `UI-25`, `FR-30` |
| **Mahasiswa (`aktif`)** | `POST /mahasiswa/pengajuan/{pendaftaran}/berkas/{berkas}/reupload` | `PerbaikanBerkasController@store` | `UI-21`–`UI-23`, `FR-26`–`FR-28` |
| **Mahasiswa (`aktif`)** | `GET /mahasiswa/notifikasi`, `PATCH /mahasiswa/notifikasi/{notifikasi}/read` | `NotifikasiController@index`, `markAsRead` | `UI-26`, `FR-31` |
| **Admin & Super Admin** | `GET /admin/dashboard` | `Admin\DashboardController@index` | `UI-27`, `FR-32` |
| **Admin & Super Admin** | `GET /admin/pengajuan` | `Admin\PengajuanController@index` | `UI-14`, `UI-24`, `FR-16`, `FR-17`, `FR-29` |
| **Admin & Super Admin** | `GET /admin/pengajuan/{pendaftaran}` | `Admin\PengajuanController@show` | `UI-15`, `UI-20`, `FR-18`, `FR-25` |
| **Admin & Super Admin** | `POST /admin/pengajuan/{pendaftaran}/mulai-periksa` | `Admin\PemeriksaanController@startReview` | `FR-24`, `FR-25` |
| **Admin & Super Admin** | `PATCH /admin/pengajuan/{pendaftaran}/berkas/{berkas}` | `Admin\PemeriksaanController@updateBerkas` | `UI-16`, `UI-17`, `FR-19`, `FR-20` |
| **Admin & Super Admin** | `POST /admin/pengajuan/{pendaftaran}/pemeriksaan` | `Admin\PemeriksaanController@storeHasil` | `UI-18`, `UI-19`, `FR-21`–`FR-25` |
| **Admin & Super Admin** | `GET /admin/registrasi`, `GET /admin/registrasi/{user}`, `POST /admin/registrasi/{user}/verifikasi` | `Admin\VerifikasiRegistrasiController@index`, `show`, `verify` | `UI-35`, `FR-41` |
| **Admin & Super Admin** | `GET /admin/laporan` | `Admin\LaporanController@index` | `UI-28`, `FR-33` |
| **Admin & Super Admin** | `GET /admin/laporan/export-zip` | `Admin\LaporanController@exportZip` | `UI-28`, `FR-34` |
| **Admin & Super Admin** | `GET /admin/kelola-website`, `PUT /admin/kelola-website/landing-page` | `Admin\LandingPageController@edit`, `update` | `UI-37`, `FR-45` |
| **Super Admin Only** | `GET /superadmin/admin`, `POST /superadmin/admin`, `PUT /superadmin/admin/{user}`, `PATCH /superadmin/admin/{user}/toggle-status` | `SuperAdmin\ManajemenAdminController@index`, `store`, `update`, `toggleStatus` | `UI-29`, `FR-35` |
| **Super Admin Only** | `GET /superadmin/paket-komprehensif`, `PUT /superadmin/paket-komprehensif` | `SuperAdmin\PaketKomprehensifController@edit`, `update` | `UI-32`, `FR-38` |
| **Super Admin Only** | `GET /superadmin/periode`, `POST /superadmin/periode`, `POST /superadmin/periode/{periode}/tutup` | `SuperAdmin\PeriodeController@index`, `store`, `closeManual` | `UI-36`, `FR-42`–`FR-44` |

### 7.3 Lapisan Service & Policy yang Direkomendasikan
- **Services (`app/Services/`):**
  - `PendaftaranService` — Validasi gatekeeper (akun aktif + periode dibuka), penyimpanan transaksi pengajuan + upload multi-file + snapshot paket.
  - `PemeriksaanService` — Evaluasi aturan prioritas status (`Perlu Perbaikan > Diproses > Selesai`), pencatatan multi-kendala & catatan, insert `sipas_riwayat_status`, dan trigger `NotifikasiService`.
  - `PerbaikanBerkasService` — Increment versi berkas, simpan file baru, update timestamp pengajuan, auto-ubah status ke `Diproses`, trigger notifikasi.
  - `PeriodeService` — Validasi anti-overlap tanggal, mekanisme buka/tutup otomatis & manual, pencatatan `sipas_riwayat_periode`.
  - `ZipExportService` — Pengumpulan versi terbaru berkas tiap mahasiswa berdasarkan filter angkatan ke struktur folder `{NPM}_{Nama_Mahasiswa}/` di dalam 1 file `.zip`.
- **Policies (`app/Policies/`):**
  - `PendaftaranPolicy` & `BerkasPolicy` — Memastikan Mahasiswa hanya bisa melihat, mengunduh, dan memperbaiki pengajuan/berkas miliknya sendiri (`NFR-04`, `NFR-05`).
- **Console Command (`app/Console/Commands/SyncPeriodePendaftaran.php`):**
  - Dijadwalkan berjalan otomatis di `routes/console.php` / `app/Console/Kernel.php` (mis. setiap jam atau setiap hari pukul 00:00 WIB) untuk mengeksekusi `PeriodeService::syncAutomaticStatuses()`.

---

## 8. Kebutuhan Non-Fungsional (NFR) & Standar Kualitas

| ID | Kategori | Standar Implementasi Backend |
| :--- | :--- | :--- |
| `NFR-01` | Performance | Halaman utama, Daftar Pengajuan, dan Detail Pengajuan dimuat ≤ 3 detik. Wajib gunakan *eager loading* (`with(...)`), paginasi, serta database index pada kolom `sipas_user_email`, `sipas_mahasiswa_npm`, `sipas_mahasiswa_angkatan`, `sipas_status_id`, dan `sipas_pendaftaran_diubah_pada`. |
| `NFR-02` | Reliability | Gunakan `DB::transaction` pada seluruh proses unggah/unggah ulang dan pemeriksaan; hapus file terunggah jika query gagal agar tidak ada data yatim atau perubahan status tidak semestinya. |
| `NFR-03` – `NFR-05` | Security | Hash password aman, proteksi CSRF, middleware role & status aktif, Policy kepemilikan data mahasiswa, dan penyimpanan berkas PDF pada private storage (bukan URL publik langsung). |
| `NFR-06` | File Validation | Validasi server-side ketat untuk tipe MIME `application/pdf` dan batas ukuran maksimal 10 MB (`max:10240`). |
| `NFR-07`, `NFR-08` | Usability | Seluruh pesan validasi Form Request, flash message sukses/error, dan notifikasi wajib berbahasa Indonesia yang jelas dan konsisten (termasuk pesan format PDF & batas 10 MB). |
| `NFR-12`, `NFR-13` | Data Integrity | Jaga konsistensi relasi FK antara pengajuan, berkas, hasil pemeriksaan, catatan petugas, waktu pembaruan, dan riwayat status. **Data pendaftaran yang sudah selesai tidak boleh dihapus** (dipertahankan sebagai arsip). |
| `NFR-14` | Maintainability | Pisahkan logika bisnis ke Service classes, validasi ke Form Requests, otorisasi ke Policies, dan patuhi konvensi standar Laravel. |

---

## 9. Rencana Implementasi Bertahap (Panduan Eksekusi untuk Antigravity)

Agar pembangunan backend berjalan sistematis dan mudah diuji terhadap frontend yang sudah ada, eksekusi pengembangan dalam urutan berikut:

1. **Fase 1 — Database & Pondasi:** Buat seluruh 13 file migration (beserta indeks & foreign key), 13 Eloquent Model beserta 17 relasinya, Database Seeders (Super Admin, 4 Status, 3 Paket Komprehensif, Konten Awal Landing Page), dan custom Middleware (`EnsureUserIsActive`, `RoleMiddleware`, `EnsureMahasiswaVerified`).
2. **Fase 2 — Autentikasi, Registrasi, & Publik:** Implementasikan Landing Page dinamis + Pencarian publik terbatas (`Guest`), Login/Logout internal, Registrasi Mahasiswa (`Menunggu Verifikasi`), Verifikasi Registrasi oleh Admin/Super Admin (`Aktif`/`Ditolak`), dan halaman Profil read-only.
3. **Fase 3 — Inti Pendaftaran, Pemeriksaan, & Perbaikan Berkas (Must Have):** Implementasikan Form Pendaftaran Sidang (Reguler/Transfer, Skripsi/Komprehensif, Snapshot Paket, Upload PDF ≤ 10 MB ke private storage), Daftar & Detail Pengajuan Admin (pencarian + filter multi-kriteria + filter waktu pembaruan terakhir), Pemeriksaan per dokumen + Pemeriksaan Akademik manual + Kategori Kendala + Prioritas Status + Catatan + Riwayat Status, serta Unggah Ulang Berkas (versioning + auto-`Diproses` walau periode ditutup).
4. **Fase 4 — Manajemen, Monitoring, & Utilitas (Should & Could Have):** Implementasikan Manajemen Akun Admin (`Super Admin`), Pengelolaan Paket Komprehensif (validasi tepat 3 materi), Pengelolaan Periode Pendaftaran + Scheduler Command otomatis + Penutupan Manual, Pengelolaan Konten Teks Landing Page (`Admin`/`Super Admin`), Notifikasi In-App Mahasiswa, Dashboard Monitoring (kartu ringkasan & data grafik), serta Laporan Pendaftaran & Ekspor Berkas ZIP per angkatan.
5. **Fase 5 — Pengujian & Sinkronisasi Frontend:** Sambungkan seluruh nama route, variabel Blade, dan format respons JSON/redirect dengan tampilan frontend yang sudah dibuat, lalu jalankan Laravel Feature Tests untuk memverifikasi seluruh Acceptance Criteria (`US-01` s.d. `US-23`).
