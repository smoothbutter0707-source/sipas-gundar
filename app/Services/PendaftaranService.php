<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\LogAktivitas;
use App\Models\PaketSidang;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Models\RiwayatStatus;
use App\Models\Status;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PendaftaranService
{
    public const SLOT_LABELS = [
        'krs' => 'KRS',
        'workshop' => 'Sertifikat Workshop',
        'kursus' => 'Sertifikat Kursus',
        'manual_book' => 'Manual Book',
        'poster' => 'Poster',
        'penyetaraan_pi' => 'Lembar Pengesahan Penyetaraan PI',
        'ijazah_transfer' => 'Ijazah Transfer Luar',
        'konversi_nilai' => 'Konversi Nilai',
        'transkrip_d3' => 'Transkrip D3',
    ];

    /**
     * Return required file slot keys for a given jalur and jenis sidang.
     *
     * @return list<string>
     */
    public static function requiredSlotKeys(string $jalur, string $jenisSidang): array
    {
        $slots = ['krs', 'workshop', 'kursus'];

        if (strtolower($jenisSidang) === 'skripsi') {
            $slots[] = 'manual_book';
            $slots[] = 'poster';
        }

        if (strtolower($jalur) === 'transfer') {
            $slots = array_merge($slots, [
                'penyetaraan_pi',
                'ijazah_transfer',
                'konversi_nilai',
                'transkrip_d3',
            ]);
        }

        return $slots;
    }

    public function getActivePeriode(): ?PeriodePendaftaran
    {
        return PeriodePendaftaran::query()
            ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
            ->first();
    }

    /**
     * Create a new sidang submission with private PDF uploads atomically.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile>  $files
     */
    public function createSubmission(User $user, array $data, array $files): Pendaftaran
    {
        if (! $user->isMahasiswa() || $user->sipas_user_status_verifikasi !== User::STATUS_AKTIF) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Akun mahasiswa Anda belum aktif untuk mengajukan pendaftaran sidang.',
            ]);
        }

        $mahasiswa = $user->mahasiswa;
        if ($mahasiswa === null) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Profil mahasiswa tidak ditemukan.',
            ]);
        }

        $periode = $this->getActivePeriode();
        if ($periode === null) {
            throw ValidationException::withMessages([
                'pengajuan' => 'Pendaftaran sidang belum dibuka atau periode pendaftaran saat ini telah ditutup.',
            ]);
        }

        $statusMenunggu = Status::query()
            ->where('sipas_status_nama', Status::MENUNGGU)
            ->firstOrFail();

        $jalur = strtolower((string) $data['jalur']) === 'transfer'
            ? Pendaftaran::JALUR_TRANSFER
            : Pendaftaran::JALUR_REGULER;

        $jenisSidang = strtolower((string) $data['jenis_sidang']) === 'komprehensif'
            ? Pendaftaran::KATEGORI_KOMPREHENSIF
            : Pendaftaran::KATEGORI_SKRIPSI;

        $paket = null;
        $paketSnapshot = null;

        if ($jenisSidang === Pendaftaran::KATEGORI_KOMPREHENSIF) {
            $paket = PaketSidang::query()
                ->where('sipas_paket_aktif', true)
                ->where('sipas_paket_id', $data['paket_id'])
                ->first();

            if ($paket === null) {
                throw ValidationException::withMessages([
                    'paket_id' => 'Paket materi Komprehensif yang dipilih tidak tersedia.',
                ]);
            }

            $paketSnapshot = [
                'nama' => $paket->sipas_paket_nama,
                'materi' => $paket->sipas_paket_materi,
            ];
        }

        $requiredSlots = self::requiredSlotKeys($jalur, $jenisSidang);
        $storedPaths = [];

        try {
            return DB::transaction(function () use (
                $user,
                $mahasiswa,
                $periode,
                $statusMenunggu,
                $jalur,
                $jenisSidang,
                $paket,
                $paketSnapshot,
                $data,
                $files,
                $requiredSlots,
                &$storedPaths
            ): Pendaftaran {
                $now = now();

                $pendaftaran = Pendaftaran::create([
                    'sipas_mahasiswa_id' => $mahasiswa->sipas_mahasiswa_id,
                    'sipas_periode_id' => $periode->sipas_periode_id,
                    'sipas_paket_id' => $paket?->sipas_paket_id,
                    'sipas_status_id' => $statusMenunggu->sipas_status_id,
                    'sipas_pendaftaran_diubah_oleh' => $user->sipas_user_id,
                    'sipas_pendaftaran_jalur' => $jalur,
                    'sipas_pendaftaran_kategori_sidang' => $jenisSidang,
                    'sipas_pendaftaran_judul' => $jenisSidang === Pendaftaran::KATEGORI_SKRIPSI
                        ? ($data['judul_skripsi'] ?? null)
                        : null,
                    'sipas_pendaftaran_dosen_pembimbing' => $jenisSidang === Pendaftaran::KATEGORI_SKRIPSI
                        ? ($data['dosen_pembimbing'] ?? null)
                        : null,
                    'sipas_pendaftaran_dosen_pi' => $jalur === Pendaftaran::JALUR_TRANSFER
                        ? ($data['pembimbing_pi'] ?? null)
                        : null,
                    'sipas_pendaftaran_paket_snapshot' => $paketSnapshot,
                    'sipas_pendaftaran_tanggal_daftar' => $now,
                    'sipas_pendaftaran_diubah_pada' => $now,
                ]);

                foreach ($requiredSlots as $slotKey) {
                    $file = $files[$slotKey] ?? null;
                    if (! $file instanceof UploadedFile) {
                        throw ValidationException::withMessages([
                            "files.{$slotKey}" => 'Berkas '.(self::SLOT_LABELS[$slotKey] ?? $slotKey).' wajib diunggah.',
                        ]);
                    }

                    $jenisLabel = self::SLOT_LABELS[$slotKey] ?? $slotKey;
                    $originalName = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 60, '').'.pdf';
                    $storedName = sprintf('%s_v1_%s.pdf', $slotKey, Str::random(12));
                    $directory = "sipas_berkas/{$pendaftaran->sipas_pendaftaran_id}";
                    $path = Storage::disk('local')->putFileAs($directory, $file, $storedName);

                    if ($path === false) {
                        throw new \RuntimeException('Gagal menyimpan berkas PDF ke penyimpanan privat.');
                    }

                    $storedPaths[] = $path;

                    Berkas::create([
                        'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                        'sipas_berkas_jenis' => $jenisLabel,
                        'sipas_berkas_nama_file' => $originalName,
                        'sipas_berkas_file_path' => $path,
                        'sipas_berkas_ukuran' => $file->getSize() ?: 0,
                        'sipas_berkas_versi' => 1,
                        'sipas_berkas_hasil' => Berkas::HASIL_BELUM_DIPERIKSA,
                        'sipas_berkas_tanggal_upload' => $now,
                    ]);
                }

                RiwayatStatus::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_status_lama_id' => null,
                    'sipas_status_baru_id' => $statusMenunggu->sipas_status_id,
                    'sipas_user_id' => $user->sipas_user_id,
                    'sipas_riwayat_waktu' => $now,
                ]);

                LogAktivitas::create([
                    'sipas_user_id' => $user->sipas_user_id,
                    'sipas_log_aksi' => "Mengajukan pendaftaran sidang {$pendaftaran->kode_pengajuan} ({$jalur} - {$jenisSidang})",
                    'sipas_log_waktu' => $now,
                ]);

                return $pendaftaran;
            });
        } catch (Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }
}
