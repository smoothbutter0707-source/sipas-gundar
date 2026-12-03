<?php

namespace App\Policies;

use App\Models\Berkas;
use App\Models\User;

class BerkasPolicy
{
    public function download(User $user, Berkas $berkas): bool
    {
        if ($user->isAdminOrSuperAdmin()) {
            return true;
        }

        return $user->isMahasiswa()
            && $berkas->pendaftaran?->mahasiswa?->sipas_user_id === $user->sipas_user_id;
    }

    public function reupload(User $user, Berkas $berkas): bool
    {
        if (! $user->isMahasiswa() || $user->sipas_user_status_verifikasi !== User::STATUS_AKTIF) {
            return false;
        }

        if ($berkas->pendaftaran?->mahasiswa?->sipas_user_id !== $user->sipas_user_id) {
            return false;
        }

        return $berkas->sipas_berkas_hasil === Berkas::HASIL_TIDAK_LENGKAP;
    }
}
