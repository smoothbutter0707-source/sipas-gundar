<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\LogAktivitas;
use App\Models\Pendaftaran;
use App\Models\RiwayatStatus;
use App\Models\Status;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PerbaikanBerkasService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    /**
     * Reupload a document marked as Tidak Lengkap.
     * Allowed even when the registration period is closed (FR-26).
     * Creates a new version row without deleting/altering previous version status,
     * and automatically transitions the submission status to Diproses (FR-28).
     */
    public function reupload(Pendaftaran $pendaftaran, Berkas $berkas, UploadedFile $file, User $user): Berkas
    {
        if ($berkas->sipas_pendaftaran_id !== $pendaftaran->sipas_pendaftaran_id) {
            abort(404);
        }

        if ($berkas->sipas_berkas_hasil !== Berkas::HASIL_TIDAK_LENGKAP) {
            throw ValidationException::withMessages([
                'berkas' => 'Hanya berkas berstatus Tidak Lengkap yang dapat diunggah ulang.',
            ]);
        }

        $latestVersion = (int) Berkas::query()
            ->where('sipas_pendaftaran_id', $pendaftaran->sipas_pendaftaran_id)
            ->where('sipas_berkas_jenis', $berkas->sipas_berkas_jenis)
            ->max('sipas_berkas_versi');

        if ((int) $berkas->sipas_berkas_versi !== $latestVersion) {
            throw ValidationException::withMessages([
                'berkas' => 'Silakan unggah ulang dari versi berkas terbaru.',
            ]);
        }

        $statusDiproses = Status::query()
            ->where('sipas_status_nama', Status::DIPROSES)
            ->firstOrFail();

        $nextVersion = $latestVersion + 1;
        $slug = Str::slug($berkas->sipas_berkas_jenis, '_');
        $originalName = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 60, '').'.pdf';
        $storedName = sprintf('%s_v%d_%s.pdf', $slug, $nextVersion, Str::random(12));
        $directory = "sipas_berkas/{$pendaftaran->sipas_pendaftaran_id}";
        $storedPath = null;

        try {
            return DB::transaction(function () use (
                $pendaftaran,
                $berkas,
                $file,
                $user,
                $statusDiproses,
                $nextVersion,
                $originalName,
                $storedName,
                $directory,
                &$storedPath
            ): Berkas {
                $storedPath = Storage::disk('local')->putFileAs($directory, $file, $storedName);
                if ($storedPath === false) {
                    throw new \RuntimeException('Gagal menyimpan berkas perbaikan ke penyimpanan privat.');
                }

                $now = now();

                $newBerkas = Berkas::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_berkas_jenis' => $berkas->sipas_berkas_jenis,
                    'sipas_berkas_nama_file' => $originalName,
                    'sipas_berkas_file_path' => $storedPath,
                    'sipas_berkas_ukuran' => $file->getSize() ?: 0,
                    'sipas_berkas_versi' => $nextVersion,
                    'sipas_berkas_hasil' => Berkas::HASIL_BELUM_DIPERIKSA,
                    'sipas_berkas_tanggal_upload' => $now,
                ]);

                $oldStatusId = $pendaftaran->sipas_status_id;

                $pendaftaran->update([
                    'sipas_status_id' => $statusDiproses->sipas_status_id,
                    'sipas_pendaftaran_diubah_oleh' => $user->sipas_user_id,
                    'sipas_pendaftaran_diubah_pada' => $now,
                ]);

                RiwayatStatus::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_status_lama_id' => $oldStatusId,
                    'sipas_status_baru_id' => $statusDiproses->sipas_status_id,
                    'sipas_user_id' => $user->sipas_user_id,
                    'sipas_riwayat_waktu' => $now,
                ]);

                $this->notifikasiService->kirim(
                    $user->sipas_user_id,
                    'Berkas berhasil diperbarui',
                    "{$berkas->sipas_berkas_jenis} versi {$nextVersion} tersimpan. Pengajuan kini berstatus Diproses dan akan diperiksa ulang oleh Admin.",
                    $pendaftaran->sipas_pendaftaran_id
                );

                LogAktivitas::create([
                    'sipas_user_id' => $user->sipas_user_id,
                    'sipas_log_aksi' => "Mengunggah ulang {$berkas->sipas_berkas_jenis} versi {$nextVersion} pada {$pendaftaran->kode_pengajuan}",
                    'sipas_log_waktu' => $now,
                ]);

                return $newBerkas;
            });
        } catch (Throwable $e) {
            if ($storedPath !== null && $storedPath !== false) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }
    }
}
