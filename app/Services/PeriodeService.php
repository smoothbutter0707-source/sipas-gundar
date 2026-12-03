<?php

namespace App\Services;

use App\Models\LogAktivitas;
use App\Models\PeriodePendaftaran;
use App\Models\RiwayatPeriode;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodeService
{
    /**
     * Create a new registration period ensuring no date overlap with non-closed periods.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPeriode(array $data, User $actor): PeriodePendaftaran
    {
        $mulai = Carbon::parse((string) $data['tanggal_mulai'])->toDateString();
        $akhir = Carbon::parse((string) $data['tanggal_akhir'])->toDateString();

        if ($akhir < $mulai) {
            throw ValidationException::withMessages([
                'tanggal_akhir' => 'Tanggal akhir periode harus sama dengan atau setelah tanggal mulai.',
            ]);
        }

        $hasOverlap = PeriodePendaftaran::query()
            ->where('sipas_periode_status', '!=', PeriodePendaftaran::STATUS_DITUTUP)
            ->whereDate('sipas_periode_tanggal_mulai', '<=', $akhir)
            ->whereDate('sipas_periode_tanggal_akhir', '>=', $mulai)
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'tanggal_mulai' => 'Rentang tanggal bertabrakan dengan periode pendaftaran lain yang belum ditutup.',
            ]);
        }

        return DB::transaction(function () use ($data, $mulai, $akhir, $actor): PeriodePendaftaran {
            $periode = PeriodePendaftaran::create([
                'sipas_periode_nama' => $data['nama'],
                'sipas_periode_tanggal_mulai' => $mulai,
                'sipas_periode_tanggal_akhir' => $akhir,
                'sipas_periode_status' => PeriodePendaftaran::STATUS_BELUM_DIBUKA,
                'sipas_periode_ditutup_manual' => false,
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $actor->sipas_user_id,
                'sipas_log_aksi' => "Membuat periode pendaftaran baru: {$periode->sipas_periode_nama} ({$mulai} s.d. {$akhir})",
                'sipas_log_waktu' => now(),
            ]);

            return $periode;
        });
    }

    /**
     * Manually open a pending or previously closed period (if not expired and no other period is open).
     */
    public function openManual(PeriodePendaftaran $periode, User $actor): PeriodePendaftaran
    {
        if ($periode->sipas_periode_status === PeriodePendaftaran::STATUS_DIBUKA) {
            throw ValidationException::withMessages([
                'periode' => 'Periode pendaftaran ini sudah berstatus Dibuka.',
            ]);
        }

        $todayDate = Carbon::today('Asia/Jakarta')->toDateString();
        if ($periode->sipas_periode_tanggal_akhir->toDateString() < $todayDate) {
            throw ValidationException::withMessages([
                'periode' => 'Periode yang tanggal akhirnya sudah terlewati tidak dapat dibuka.',
            ]);
        }

        $hasOtherOpen = PeriodePendaftaran::query()
            ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
            ->where('sipas_periode_id', '!=', $periode->sipas_periode_id)
            ->exists();

        if ($hasOtherOpen) {
            throw ValidationException::withMessages([
                'periode' => 'Masih ada periode lain yang berstatus Dibuka. Tutup periode tersebut terlebih dahulu.',
            ]);
        }

        return DB::transaction(function () use ($periode, $actor): PeriodePendaftaran {
            $oldStatus = $periode->sipas_periode_status;
            $now = now();

            $periode->update([
                'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
                'sipas_periode_ditutup_manual' => false,
            ]);

            RiwayatPeriode::create([
                'sipas_periode_id' => $periode->sipas_periode_id,
                'sipas_user_id' => $actor->sipas_user_id,
                'sipas_riwayat_periode_sebelumnya' => $oldStatus,
                'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DIBUKA,
                'sipas_riwayat_periode_keterangan' => 'Dibuka manual oleh Super Admin',
                'sipas_riwayat_periode_tanggal' => $now,
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $actor->sipas_user_id,
                'sipas_log_aksi' => "Membuka manual periode {$periode->sipas_periode_nama}",
                'sipas_log_waktu' => $now,
            ]);

            return $periode->fresh();
        });
    }

    /**
     * Manually close an open (or pending) period by Super Admin so scheduler will never re-open it.
     */
    public function closeManual(PeriodePendaftaran $periode, User $actor): PeriodePendaftaran
    {
        if ($periode->sipas_periode_status === PeriodePendaftaran::STATUS_DITUTUP) {
            throw ValidationException::withMessages([
                'periode' => 'Periode pendaftaran ini sudah berstatus Ditutup.',
            ]);
        }

        return DB::transaction(function () use ($periode, $actor): PeriodePendaftaran {
            $oldStatus = $periode->sipas_periode_status;
            $now = now();

            $periode->update([
                'sipas_periode_status' => PeriodePendaftaran::STATUS_DITUTUP,
                'sipas_periode_ditutup_manual' => true,
            ]);

            RiwayatPeriode::create([
                'sipas_periode_id' => $periode->sipas_periode_id,
                'sipas_user_id' => $actor->sipas_user_id,
                'sipas_riwayat_periode_sebelumnya' => $oldStatus,
                'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DITUTUP,
                'sipas_riwayat_periode_keterangan' => 'Ditutup manual oleh Super Admin',
                'sipas_riwayat_periode_tanggal' => $now,
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $actor->sipas_user_id,
                'sipas_log_aksi' => "Menutup manual periode {$periode->sipas_periode_nama}",
                'sipas_log_waktu' => $now,
            ]);

            return $periode->fresh();
        });
    }

    /**
     * Automatically close expired open periods and open eligible pending periods.
     *
     * @return array{opened: int, closed: int}
     */
    public function syncAutomaticStatuses(?Carbon $today = null): array
    {
        $todayDate = ($today ?? Carbon::today('Asia/Jakarta'))->toDateString();
        $opened = 0;
        $closed = 0;

        DB::transaction(function () use ($todayDate, &$opened, &$closed): void {
            $now = now();

            $expiredPeriods = PeriodePendaftaran::query()
                ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
                ->whereDate('sipas_periode_tanggal_akhir', '<', $todayDate)
                ->get();

            foreach ($expiredPeriods as $periode) {
                $oldStatus = $periode->sipas_periode_status;
                $periode->update([
                    'sipas_periode_status' => PeriodePendaftaran::STATUS_DITUTUP,
                ]);

                RiwayatPeriode::create([
                    'sipas_periode_id' => $periode->sipas_periode_id,
                    'sipas_user_id' => null,
                    'sipas_riwayat_periode_sebelumnya' => $oldStatus,
                    'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DITUTUP,
                    'sipas_riwayat_periode_keterangan' => 'Ditutup otomatis',
                    'sipas_riwayat_periode_tanggal' => $now,
                ]);

                $closed++;
            }

            $hasOpenPeriode = PeriodePendaftaran::query()
                ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
                ->exists();

            if (! $hasOpenPeriode) {
                $eligiblePeriode = PeriodePendaftaran::query()
                    ->where('sipas_periode_status', PeriodePendaftaran::STATUS_BELUM_DIBUKA)
                    ->where('sipas_periode_ditutup_manual', false)
                    ->whereDate('sipas_periode_tanggal_mulai', '<=', $todayDate)
                    ->whereDate('sipas_periode_tanggal_akhir', '>=', $todayDate)
                    ->orderBy('sipas_periode_tanggal_mulai')
                    ->orderBy('sipas_periode_id')
                    ->first();

                if ($eligiblePeriode !== null) {
                    $oldStatus = $eligiblePeriode->sipas_periode_status;
                    $eligiblePeriode->update([
                        'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
                    ]);

                    RiwayatPeriode::create([
                        'sipas_periode_id' => $eligiblePeriode->sipas_periode_id,
                        'sipas_user_id' => null,
                        'sipas_riwayat_periode_sebelumnya' => $oldStatus,
                        'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DIBUKA,
                        'sipas_riwayat_periode_keterangan' => 'Dibuka otomatis',
                        'sipas_riwayat_periode_tanggal' => $now,
                    ]);

                    $opened++;
                }
            }
        });

        return [
            'opened' => $opened,
            'closed' => $closed,
        ];
    }
}
