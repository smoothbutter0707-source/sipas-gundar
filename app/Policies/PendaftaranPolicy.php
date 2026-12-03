<?php

namespace App\Policies;

use App\Models\Pendaftaran;
use App\Models\User;

class PendaftaranPolicy
{
    public function view(User $user, Pendaftaran $pendaftaran): bool
    {
        if ($user->isAdminOrSuperAdmin()) {
            return true;
        }

        return $user->isMahasiswa()
            && $pendaftaran->mahasiswa?->sipas_user_id === $user->sipas_user_id;
    }

    public function reupload(User $user, Pendaftaran $pendaftaran): bool
    {
        return $user->isMahasiswa()
            && $user->sipas_user_status_verifikasi === User::STATUS_AKTIF
            && $pendaftaran->mahasiswa?->sipas_user_id === $user->sipas_user_id;
    }
}
