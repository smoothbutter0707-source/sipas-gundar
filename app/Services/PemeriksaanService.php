<?php

namespace App\Services;

use App\Models\Berkas;
use App\Models\Catatan;
use App\Models\LogAktivitas;
use App\Models\Pendaftaran;
use App\Models\RiwayatStatus;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PemeriksaanService
{
    public function __construct(
        private readonly NotifikasiService $notifikasiService,
    ) {}

    public static function normalizeKategori(string $value): string
    {
        return match (strtolower(trim($value))) {
            'persyaratan terpenuhi', 'terpenuhi' => Catatan::KATEGORI_TERPENUHI,
            'kendala berkas' => Catatan::KATEGORI_KENDALA_BERKAS,
            'kendala cicilan', 'cicilan' => Catatan::KATEGORI_CICILAN,
            'kendala nilai' => Catatan::KATEGORI_KENDALA_NILAI,
            default => Catatan::KATEGORI_TERPENUHI,
        };
    }

    /**
     * Determine target status based on priority:
     * 1. Perlu Perbaikan (if Kendala Berkas OR Cicilan)
     * 2. Diproses (if only Kendala Nilai)
     * 3. Selesai (if Terpenuhi without any constraint)
     *
     * @param  list<string>  $normalizedCategories
     */
    public static function resolveTargetStatusName(array $normalizedCategories): string
    {
        if (
            in_array(Catatan::KATEGORI_KENDALA_BERKAS, $normalizedCategories, true)
            || in_array(Catatan::KATEGORI_CICILAN, $normalizedCategories, true)
        ) {
            return Status::PERLU_PERBAIKAN;
        }

        if (in_array(Catatan::KATEGORI_KENDALA_NILAI, $normalizedCategories, true)) {
            return Status::DIPROSES;
        }

        return Status::SELESAI;
    }

    public function startReview(Pendaftaran $pendaftaran, User $admin): Pendaftaran
    {
        return DB::transaction(function () use ($pendaftaran, $admin): Pendaftaran {
            $pendaftaran->loadMissing(['status', 'mahasiswa']);
            $statusDiproses = Status::query()
                ->where('sipas_status_nama', Status::DIPROSES)
                ->firstOrFail();

            $oldStatusId = $pendaftaran->sipas_status_id;
            $now = now();

            $pendaftaran->update([
                'sipas_status_id' => $statusDiproses->sipas_status_id,
                'sipas_pendaftaran_diubah_oleh' => $admin->sipas_user_id,
                'sipas_pendaftaran_diubah_pada' => $now,
            ]);

            if ($oldStatusId !== $statusDiproses->sipas_status_id) {
                RiwayatStatus::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_status_lama_id' => $oldStatusId,
                    'sipas_status_baru_id' => $statusDiproses->sipas_status_id,
                    'sipas_user_id' => $admin->sipas_user_id,
                    'sipas_riwayat_waktu' => $now,
                ]);

                if ($pendaftaran->mahasiswa?->sipas_user_id !== null) {
                    $this->notifikasiService->kirim(
                        $pendaftaran->mahasiswa->sipas_user_id,
                        'Status pengajuan diperbarui',
                        "Pengajuan {$pendaftaran->kode_pengajuan} sedang diproses oleh Admin.",
                        $pendaftaran->sipas_pendaftaran_id
                    );
                }
            }

            LogAktivitas::create([
                'sipas_user_id' => $admin->sipas_user_id,
                'sipas_log_aksi' => "Memulai pemeriksaan pengajuan {$pendaftaran->kode_pengajuan}",
                'sipas_log_waktu' => $now,
            ]);

            return $pendaftaran->fresh(['status']);
        });
    }

    public function updateBerkasStatus(
        Pendaftaran $pendaftaran,
        Berkas $berkas,
        string $hasil,
        ?string $catatan,
        User $admin
    ): Berkas {
        if ($berkas->sipas_pendaftaran_id !== $pendaftaran->sipas_pendaftaran_id) {
            abort(404);
        }

        return DB::transaction(function () use ($pendaftaran, $berkas, $hasil, $catatan, $admin): Berkas {
            $now = now();

            $berkas->update([
                'sipas_berkas_hasil' => $hasil,
                'sipas_berkas_catatan' => $hasil === Berkas::HASIL_TIDAK_LENGKAP ? $catatan : null,
            ]);

            $pendaftaran->update([
                'sipas_pendaftaran_diubah_oleh' => $admin->sipas_user_id,
                'sipas_pendaftaran_diubah_pada' => $now,
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $admin->sipas_user_id,
                'sipas_log_aksi' => "Memperbarui status berkas {$berkas->sipas_berkas_jenis} ({$pendaftaran->kode_pengajuan}): {$hasil}",
                'sipas_log_waktu' => $now,
            ]);

            return $berkas->fresh();
        });
    }

    /**
     * Save complete review decision: per-document statuses, academic SIA notes, constraint categories,
     * priority-derived submission status, history log, and student notification.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeHasil(Pendaftaran $pendaftaran, array $data, User $admin): Pendaftaran
    {
        $rawCategories = $data['kategori_hasil'] ?? [];
        if (! is_array($rawCategories)) {
            $rawCategories = [$rawCategories];
        }

        $normalizedCategories = collect($rawCategories)
            ->map(fn ($item) => self::normalizeKategori((string) $item))
            ->unique()
            ->values()
            ->all();

        if ($normalizedCategories === []) {
            $normalizedCategories = [Catatan::KATEGORI_TERPENUHI];
        }

        $hasKendala = collect($normalizedCategories)->contains(
            fn (string $kat) => $kat !== Catatan::KATEGORI_TERPENUHI
        );

        if ($hasKendala) {
            $normalizedCategories = collect($normalizedCategories)
                ->reject(fn (string $kat) => $kat === Catatan::KATEGORI_TERPENUHI)
                ->values()
                ->all();
        }

        $catatanIsi = trim((string) ($data['catatan_pemeriksaan'] ?? ''));
        if ($hasKendala && $catatanIsi === '') {
            throw ValidationException::withMessages([
                'catatan_pemeriksaan' => 'Catatan pemeriksaan wajib diisi apabila terdapat kendala.',
            ]);
        }

        $targetStatusName = self::resolveTargetStatusName($normalizedCategories);
        $targetStatus = Status::query()
            ->where('sipas_status_nama', $targetStatusName)
            ->firstOrFail();

        return DB::transaction(function () use (
            $pendaftaran,
            $data,
            $admin,
            $normalizedCategories,
            $catatanIsi,
            $targetStatus
        ): Pendaftaran {
            $pendaftaran->loadMissing(['berkas', 'mahasiswa', 'status']);
            $now = now();

            $berkasHasilInput = $data['berkas_hasil'] ?? [];
            $berkasCatatanInput = $data['berkas_catatan'] ?? [];

            foreach ($berkasHasilInput as $berkasId => $hasil) {
                $berkas = $pendaftaran->berkas->firstWhere('sipas_berkas_id', (int) $berkasId);
                if ($berkas === null) {
                    continue;
                }

                $normalizedHasil = match (strtolower(trim((string) $hasil))) {
                    'lengkap' => Berkas::HASIL_LENGKAP,
                    'tidak_lengkap', 'tidak lengkap' => Berkas::HASIL_TIDAK_LENGKAP,
                    default => Berkas::HASIL_BELUM_DIPERIKSA,
                };

                $docNote = isset($berkasCatatanInput[$berkasId])
                    ? trim((string) $berkasCatatanInput[$berkasId])
                    : $berkas->sipas_berkas_catatan;

                $berkas->update([
                    'sipas_berkas_hasil' => $normalizedHasil,
                    'sipas_berkas_catatan' => $normalizedHasil === Berkas::HASIL_TIDAK_LENGKAP
                        ? ($docNote !== '' ? $docNote : null)
                        : null,
                ]);
            }

            $tindakLanjut = trim((string) ($data['tindak_lanjut'] ?? ''));
            $tampilKeMahasiswa = (bool) ($data['tampil_ke_mahasiswa'] ?? true);

            foreach ($normalizedCategories as $kategori) {
                Catatan::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_user_id' => $admin->sipas_user_id,
                    'sipas_catatan_kategori' => $kategori,
                    'sipas_catatan_isi' => $catatanIsi !== '' ? $catatanIsi : null,
                    'sipas_catatan_tindak_lanjut' => $tindakLanjut !== '' ? $tindakLanjut : null,
                    'sipas_catatan_tampil_ke_mahasiswa' => $tampilKeMahasiswa,
                    'sipas_catatan_tanggal' => $now,
                ]);
            }

            $hasilAkademik = trim((string) ($data['hasil_akademik'] ?? ''));
            $catatanAkademik = trim((string) ($data['catatan_akademik'] ?? ''));
            if ($hasilAkademik !== '' || $catatanAkademik !== '') {
                $academicSummary = sprintf(
                    '[Pemeriksaan Akademik SIA: %s]%s',
                    $hasilAkademik === 'belum_terpenuhi' ? 'Belum Terpenuhi' : 'Terpenuhi',
                    $catatanAkademik !== '' ? " {$catatanAkademik}" : ''
                );

                Catatan::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_user_id' => $admin->sipas_user_id,
                    'sipas_catatan_kategori' => $hasilAkademik === 'belum_terpenuhi'
                        ? Catatan::KATEGORI_KENDALA_NILAI
                        : Catatan::KATEGORI_TERPENUHI,
                    'sipas_catatan_isi' => $academicSummary,
                    'sipas_catatan_tindak_lanjut' => null,
                    'sipas_catatan_tampil_ke_mahasiswa' => false,
                    'sipas_catatan_tanggal' => $now,
                ]);
            }

            $oldStatusId = $pendaftaran->sipas_status_id;

            $pendaftaran->update([
                'sipas_status_id' => $targetStatus->sipas_status_id,
                'sipas_pendaftaran_diubah_oleh' => $admin->sipas_user_id,
                'sipas_pendaftaran_diubah_pada' => $now,
            ]);

            if ($oldStatusId !== $targetStatus->sipas_status_id) {
                RiwayatStatus::create([
                    'sipas_pendaftaran_id' => $pendaftaran->sipas_pendaftaran_id,
                    'sipas_status_lama_id' => $oldStatusId,
                    'sipas_status_baru_id' => $targetStatus->sipas_status_id,
                    'sipas_user_id' => $admin->sipas_user_id,
                    'sipas_riwayat_waktu' => $now,
                ]);
            }

            if ($pendaftaran->mahasiswa?->sipas_user_id !== null) {
                $notifPesan = match ($targetStatus->sipas_status_nama) {
                    Status::PERLU_PERBAIKAN => "Pengajuan {$pendaftaran->kode_pengajuan} perlu perbaikan. Periksa catatan pemeriksaan, lalu unggah ulang berkas yang ditandai Tidak Lengkap.",
                    Status::SELESAI => "Selamat! Pengajuan {$pendaftaran->kode_pengajuan} telah memenuhi seluruh persyaratan dan berstatus Selesai.",
                    default => "Pengajuan {$pendaftaran->kode_pengajuan} sedang dalam status {$targetStatus->sipas_status_nama}.",
                };

                $this->notifikasiService->kirim(
                    $pendaftaran->mahasiswa->sipas_user_id,
                    'Status pengajuan diperbarui',
                    $notifPesan,
                    $pendaftaran->sipas_pendaftaran_id
                );
            }

            LogAktivitas::create([
                'sipas_user_id' => $admin->sipas_user_id,
                'sipas_log_aksi' => "Menyimpan hasil pemeriksaan {$pendaftaran->kode_pengajuan} (Status: {$targetStatus->sipas_status_nama})",
                'sipas_log_waktu' => $now,
            ]);

            return $pendaftaran->fresh(['status', 'berkas', 'catatan', 'riwayatStatus']);
        });
    }
}
