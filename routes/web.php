<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LandingPageController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PemeriksaanController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\VerifikasiRegistrasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MahasiswaDashboardController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PerbaikanBerkasController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SuperAdmin\ManajemenAdminController;
use App\Http\Controllers\SuperAdmin\PaketKomprehensifController;
use App\Http\Controllers\SuperAdmin\PeriodeController;
use Illuminate\Support\Facades\Route;

// Halaman Publik & Pencarian Status Pengajuan Terbatas (Guest)
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/cari-pengajuan', [LandingController::class, 'search'])->name('landing.search');

// Autentikasi & Registrasi (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'choose'])->name('register');
    Route::get('/registrasi', [RegisterController::class, 'show'])->name('registrasi.show');
    Route::get('/register/mahasiswa', [RegisterController::class, 'show'])->name('register.mahasiswa');
    Route::post('/registrasi', [RegisterController::class, 'store'])->name('registrasi.store');
    Route::view('/register/admin', 'auth.registrasi-admin')->name('register.admin');
});

Route::get('/register/success', [RegisterController::class, 'success'])->name('register.success');

// Rute Terautentikasi (Semua Role Aktif)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
    Route::get('/berkas/{berkas}/download', [BerkasController::class, 'download'])->name('berkas.download');

    // Portal Mahasiswa
    Route::prefix('mahasiswa')
        ->name('mahasiswa.')
        ->middleware('role:Mahasiswa')
        ->group(function () {
            Route::get('/status-verifikasi', [MahasiswaDashboardController::class, 'verificationStatus'])
                ->name('status-verifikasi');

            Route::middleware('mahasiswa.aktif')->group(function () {
                Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');
                Route::get('/pengajuan', [PendaftaranController::class, 'index'])->name('pengajuan.index');
                Route::get('/pengajuan/buat', [PendaftaranController::class, 'create'])->name('pengajuan.create');
                Route::get('/pengajuan/create', [PendaftaranController::class, 'create'])->name('pengajuan.create-alias');
                Route::post('/pengajuan', [PendaftaranController::class, 'store'])->name('pengajuan.store');
                Route::get('/pengajuan/{pendaftaran}', [PendaftaranController::class, 'show'])->name('pengajuan.show');
                Route::post('/pengajuan/{pendaftaran}/berkas/{berkas}/reupload', [PerbaikanBerkasController::class, 'store'])
                    ->name('berkas.reupload');

                Route::get('/riwayat', [PendaftaranController::class, 'riwayat'])->name('riwayat');
                Route::get('/riwayat/{pendaftaran}', [PendaftaranController::class, 'show'])->name('riwayat.show');

                Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
                Route::patch('/notifikasi/{notifikasi}/read', [NotifikasiController::class, 'markAsRead'])
                    ->name('notifikasi.read');

                Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
            });
        });

    // Portal Admin (Admin & Super Admin)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:Admin,Super Admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
            Route::get('/pengajuan/{pendaftaran}', [AdminPengajuanController::class, 'show'])->name('pengajuan.show');
            Route::post('/pengajuan/{pendaftaran}/mulai-periksa', [PemeriksaanController::class, 'startReview'])->name('pengajuan.start-review');
            Route::patch('/pengajuan/{pendaftaran}/berkas/{berkas}', [PemeriksaanController::class, 'updateBerkas'])->name('pengajuan.berkas.update');
            Route::post('/pengajuan/{pendaftaran}/pemeriksaan', [PemeriksaanController::class, 'storeHasil'])->name('pengajuan.pemeriksaan.store');

            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
            Route::get('/laporan/export-zip', [LaporanController::class, 'exportZip'])->name('laporan.export-zip');

            Route::get('/registrasi', [VerifikasiRegistrasiController::class, 'index'])->name('registrasi.index');
            Route::get('/registrasi/{user}', [VerifikasiRegistrasiController::class, 'show'])->name('registrasi.show');
            Route::post('/registrasi/{user}/verifikasi', [VerifikasiRegistrasiController::class, 'verify'])->name('registrasi.verify');

            Route::get('/kelola-website', [LandingPageController::class, 'edit'])->name('kelola-website');
            Route::put('/kelola-website/landing-page', [LandingPageController::class, 'update'])->name('kelola-website.update');

            Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
        });

    // Portal Super Admin
    Route::prefix('super-admin')
        ->name('super-admin.')
        ->middleware('role:Super Admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
            Route::get('/pengajuan/{pendaftaran}', [AdminPengajuanController::class, 'show'])->name('pengajuan.show');
            Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
            Route::get('/laporan/export-zip', [LaporanController::class, 'exportZip'])->name('laporan.export-zip');

            Route::get('/manajemen-admin', [ManajemenAdminController::class, 'index'])->name('manajemen-admin');
            Route::get('/paket-komprehensif', [PaketKomprehensifController::class, 'edit'])->name('paket-komprehensif');
            Route::get('/kelola-website', [LandingPageController::class, 'edit'])->name('kelola-website');
            Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
        });

    // Endpoint Eksklusif Super Admin (Sesuai Peta Routes PRD 7.2)
    Route::prefix('superadmin')
        ->name('super-admin.')
        ->middleware('role:Super Admin')
        ->group(function () {
            Route::get('/admin', [ManajemenAdminController::class, 'index'])->name('admin.index');
            Route::post('/admin', [ManajemenAdminController::class, 'store'])->name('admin.store');
            Route::put('/admin/{user}', [ManajemenAdminController::class, 'update'])->name('admin.update');
            Route::patch('/admin/{user}/toggle-status', [ManajemenAdminController::class, 'toggleStatus'])->name('admin.toggle-status');

            Route::get('/paket-komprehensif', [PaketKomprehensifController::class, 'edit'])->name('paket-komprehensif.edit');
            Route::put('/paket-komprehensif', [PaketKomprehensifController::class, 'update'])->name('paket-komprehensif.update');

            Route::get('/periode', [PeriodeController::class, 'index'])->name('periode.index');
            Route::post('/periode', [PeriodeController::class, 'store'])->name('periode.store');
            Route::post('/periode/sync', [PeriodeController::class, 'sync'])->name('periode.sync');
            Route::post('/periode/{periode}/buka', [PeriodeController::class, 'openManual'])->name('periode.open');
            Route::post('/periode/{periode}/tutup', [PeriodeController::class, 'closeManual'])->name('periode.close');
        });
});
