<?php

namespace Database\Seeders;

use App\Models\LandingPageContent;
use App\Models\User;
use Illuminate\Database\Seeder;

class LandingPageContentSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminId = User::where('sipas_user_role', User::ROLE_SUPER_ADMIN)
            ->value('sipas_user_id');

        $contents = [
            [
                'sipas_landing_content_key' => 'label_prodi',
                'sipas_landing_content_judul' => 'Label Program Studi',
                'sipas_landing_content_isi' => 'Program Studi Sistem Informasi — Fakultas Ilmu Komputer dan Teknologi Informasi',
            ],
            [
                'sipas_landing_content_key' => 'hero_judul',
                'sipas_landing_content_judul' => 'Judul Utama',
                'sipas_landing_content_isi' => 'Selamat Datang di Sistem Pendaftaran Sidang Sistem Informasi!',
            ],
            [
                'sipas_landing_content_key' => 'hero_deskripsi',
                'sipas_landing_content_judul' => 'Deskripsi Utama',
                'sipas_landing_content_isi' => 'Daftar sidang sarjana, unggah berkas persyaratan, dan pantau status pendaftaranmu dalam satu tempat. Masuk dengan email kampus untuk mulai.',
            ],
            [
                'sipas_landing_content_key' => 'hero_cta',
                'sipas_landing_content_judul' => 'Teks Tombol Utama',
                'sipas_landing_content_isi' => 'Login untuk mendaftar',
            ],
            [
                'sipas_landing_content_key' => 'search_placeholder',
                'sipas_landing_content_judul' => 'Placeholder Pencarian',
                'sipas_landing_content_isi' => 'Cari Nama atau NPM untuk melihat Riwayat dan Status Pengajuan',
            ],
            [
                'sipas_landing_content_key' => 'cara_daftar_header',
                'sipas_landing_content_judul' => 'Cara daftar sidang',
                'sipas_landing_content_isi' => 'Empat langkah dari akun sampai status pendaftaran.',
            ],
            [
                'sipas_landing_content_key' => 'langkah_1',
                'sipas_landing_content_judul' => 'Masuk akun',
                'sipas_landing_content_isi' => 'Buat akun dan masuk dengan email kampusmu.',
            ],
            [
                'sipas_landing_content_key' => 'langkah_2',
                'sipas_landing_content_judul' => 'Unggah berkas',
                'sipas_landing_content_isi' => 'Isi data diri, lalu unggah KRS aktif, kursus, dan workshop.',
            ],
            [
                'sipas_landing_content_key' => 'langkah_3',
                'sipas_landing_content_judul' => 'Tunggu verifikasi',
                'sipas_landing_content_isi' => 'Admin mencocokkan berkasmu dengan data SIA.',
            ],
            [
                'sipas_landing_content_key' => 'langkah_4',
                'sipas_landing_content_judul' => 'Pantau status',
                'sipas_landing_content_isi' => 'Cek hasil dan notifikasi. Ada kekurangan? Unggah ulang.',
            ],
            [
                'sipas_landing_content_key' => 'paket_header',
                'sipas_landing_content_judul' => 'Paket Materi Ujian Komprehensif',
                'sipas_landing_content_isi' => 'Mahasiswa sidang Komprehensif memilih satu dari tiga paket materi berikut.',
            ],
            [
                'sipas_landing_content_key' => 'footer_kiri',
                'sipas_landing_content_judul' => 'Footer Kiri',
                'sipas_landing_content_isi' => 'SIPAS – Sistem Informasi Pendaftaran Sidang Sarjana',
            ],
            [
                'sipas_landing_content_key' => 'footer_kanan',
                'sipas_landing_content_judul' => 'Footer Kanan',
                'sipas_landing_content_isi' => 'Program Studi Sistem Informasi – Universitas Gunadarma',
            ],
            [
                'sipas_landing_content_key' => 'pesan_periode_ditutup',
                'sipas_landing_content_judul' => 'Pesan Saat Pendaftaran Ditutup',
                'sipas_landing_content_isi' => 'Pendaftaran sidang periode ini telah ditutup. Silakan hubungi admin prodi untuk informasi lebih lanjut.',
            ],
        ];

        foreach ($contents as $item) {
            LandingPageContent::updateOrCreate(
                ['sipas_landing_content_key' => $item['sipas_landing_content_key']],
                [
                    'sipas_landing_content_judul' => $item['sipas_landing_content_judul'],
                    'sipas_landing_content_isi' => $item['sipas_landing_content_isi'],
                    'sipas_user_id' => $superAdminId,
                ]
            );
        }
    }
}
