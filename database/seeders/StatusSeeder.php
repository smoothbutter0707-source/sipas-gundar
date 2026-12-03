<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            Status::MENUNGGU,
            Status::DIPROSES,
            Status::PERLU_PERBAIKAN,
            Status::SELESAI,
        ];

        foreach ($statuses as $nama) {
            Status::firstOrCreate(['sipas_status_nama' => $nama]);
        }
    }
}
