<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['sipas_user_email' => 'superadmin@sipas.gunadarma.ac.id'],
            [
                'sipas_user_nama' => 'Dr. Retno Wulandari',
                'sipas_user_password' => Hash::make('password'),
                'sipas_user_role' => User::ROLE_SUPER_ADMIN,
                'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
                'sipas_user_aktif' => true,
            ]
        );
    }
}
