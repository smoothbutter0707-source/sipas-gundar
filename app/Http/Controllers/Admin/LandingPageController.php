<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLandingPageRequest;
use App\Models\LandingPageContent;
use App\Models\LogAktivitas;
use App\Models\PeriodePendaftaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function edit(Request $request): View
    {
        $contents = LandingPageContent::query()
            ->get()
            ->keyBy('sipas_landing_content_key');

        $activePeriode = PeriodePendaftaran::query()
            ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
            ->first();

        $latestPeriode = $activePeriode ?? PeriodePendaftaran::query()
            ->orderByDesc('sipas_periode_id')
            ->first();

        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.kelola-website', [
            'role' => $roleKey,
            'contents' => $contents,
            'activePeriode' => $activePeriode,
            'latestPeriode' => $latestPeriode,
        ]);
    }

    public function update(UpdateLandingPageRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $keys = [
            'label_prodi' => 'Label Program Studi',
            'hero_judul' => 'Judul Utama',
            'hero_deskripsi' => 'Deskripsi Utama',
            'hero_cta' => 'Teks Tombol Utama',
            'search_placeholder' => 'Placeholder Pencarian',
            'footer_kiri' => 'Footer Kiri',
            'footer_kanan' => 'Footer Kanan',
        ];

        if ($user->isSuperAdmin() && array_key_exists('pesan_periode_ditutup', $validated) && $validated['pesan_periode_ditutup'] !== null) {
            $keys['pesan_periode_ditutup'] = 'Pesan Saat Pendaftaran Ditutup';
        }

        DB::transaction(function () use ($keys, $validated, $user): void {
            foreach ($keys as $key => $judul) {
                LandingPageContent::updateOrCreate(
                    ['sipas_landing_content_key' => $key],
                    [
                        'sipas_landing_content_judul' => $judul,
                        'sipas_landing_content_isi' => $validated[$key],
                        'sipas_user_id' => $user->sipas_user_id,
                    ]
                );
            }

            LogAktivitas::create([
                'sipas_user_id' => $user->sipas_user_id,
                'sipas_log_aksi' => 'Memperbarui konten teks Landing Page',
                'sipas_log_waktu' => now(),
            ]);
        });

        $routeName = $user->isSuperAdmin() ? 'super-admin.kelola-website' : 'admin.kelola-website';

        return redirect()
            ->route($routeName)
            ->with('success', 'Pengaturan tampilan website berhasil disimpan.');
    }
}
