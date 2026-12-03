<?php

namespace Database\Seeders;

use App\Models\PaketSidang;
use Illuminate\Database\Seeder;

class PaketSidangSeeder extends Seeder
{
    public function run(): void
    {
        $pakets = [
            [
                'sipas_paket_nama' => 'Paket 1',
                'sipas_paket_materi' => [
                    'Desain dan Manajemen Jaringan Komputer',
                    'Sistem Keamanan dan Teknologi Informasi',
                    'Sistem Operasi',
                ],
                'sipas_paket_aktif' => true,
            ],
            [
                'sipas_paket_nama' => 'Paket 2',
                'sipas_paket_materi' => [
                    'Analisis dan Perancangan Sistem Informasi',
                    'Interaksi Manusia dan Komputer',
                    'Sistem Basis Data 2',
                ],
                'sipas_paket_aktif' => true,
            ],
            [
                'sipas_paket_nama' => 'Paket 3',
                'sipas_paket_materi' => [
                    'Pemrograman Berorientasi Objek',
                    'Struktur dan Organisasi Data',
                    'Testing dan Implementasi Sistem',
                ],
                'sipas_paket_aktif' => true,
            ],
        ];

        foreach ($pakets as $paket) {
            PaketSidang::updateOrCreate(
                ['sipas_paket_nama' => $paket['sipas_paket_nama']],
                [
                    'sipas_paket_materi' => $paket['sipas_paket_materi'],
                    'sipas_paket_aktif' => $paket['sipas_paket_aktif'],
                ]
            );
        }
    }
}
