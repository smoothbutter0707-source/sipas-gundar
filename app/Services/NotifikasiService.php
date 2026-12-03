<?php

namespace App\Services;

use App\Models\Notifikasi;

class NotifikasiService
{
    public function kirim(int $userId, string $judul, string $pesan, ?int $pendaftaranId = null): Notifikasi
    {
        return Notifikasi::create([
            'sipas_user_id' => $userId,
            'sipas_pendaftaran_id' => $pendaftaranId,
            'sipas_notifikasi_judul' => $judul,
            'sipas_notifikasi_pesan' => $pesan,
            'sipas_notifikasi_sudah_dibaca' => false,
            'sipas_notifikasi_tanggal' => now(),
        ]);
    }
}
