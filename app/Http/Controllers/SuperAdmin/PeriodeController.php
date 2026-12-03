<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StorePeriodeRequest;
use App\Models\PeriodePendaftaran;
use App\Models\RiwayatPeriode;
use App\Services\PeriodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeriodeController extends Controller
{
    public function __construct(
        private readonly PeriodeService $periodeService,
    ) {}

    public function index(): View
    {
        $periodes = PeriodePendaftaran::query()
            ->orderByDesc('sipas_periode_tanggal_mulai')
            ->orderByDesc('sipas_periode_id')
            ->get();

        $riwayats = RiwayatPeriode::query()
            ->with(['periode', 'user'])
            ->orderByDesc('sipas_riwayat_periode_tanggal')
            ->orderByDesc('sipas_riwayat_periode_id')
            ->limit(20)
            ->get();

        return view('super-admin.periode', [
            'periodes' => $periodes,
            'riwayats' => $riwayats,
        ]);
    }

    public function store(StorePeriodeRequest $request): RedirectResponse
    {
        $periode = $this->periodeService->createPeriode($request->validated(), $request->user());

        return redirect()
            ->route('super-admin.periode.index')
            ->with('success', "Periode {$periode->sipas_periode_nama} berhasil ditambahkan dengan status Belum Dibuka.");
    }

    public function openManual(Request $request, PeriodePendaftaran $periode): RedirectResponse
    {
        $opened = $this->periodeService->openManual($periode, $request->user());

        return redirect()
            ->route('super-admin.periode.index')
            ->with('success', "Periode {$opened->sipas_periode_nama} berhasil dibuka. Mahasiswa aktif kini dapat mengajukan pendaftaran sidang.");
    }

    public function closeManual(Request $request, PeriodePendaftaran $periode): RedirectResponse
    {
        $closed = $this->periodeService->closeManual($periode, $request->user());

        return redirect()
            ->route('super-admin.periode.index')
            ->with('success', "Periode {$closed->sipas_periode_nama} berhasil ditutup secara manual.");
    }

    public function sync(): RedirectResponse
    {
        $result = $this->periodeService->syncAutomaticStatuses();

        return redirect()
            ->route('super-admin.periode.index')
            ->with('success', "Sinkronisasi selesai: {$result['opened']} periode dibuka, {$result['closed']} periode ditutup.");
    }
}
