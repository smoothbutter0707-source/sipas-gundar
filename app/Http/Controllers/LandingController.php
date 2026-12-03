<?php

namespace App\Http\Controllers;

use App\Models\LandingPageContent;
use App\Models\PaketSidang;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(Request $request): View
    {
        $contents = LandingPageContent::query()
            ->get()
            ->keyBy('sipas_landing_content_key');

        $pakets = PaketSidang::query()
            ->where('sipas_paket_aktif', true)
            ->orderBy('sipas_paket_id')
            ->get();

        $activePeriode = PeriodePendaftaran::query()
            ->where('sipas_periode_status', PeriodePendaftaran::STATUS_DIBUKA)
            ->first();

        $hasAnyPeriode = PeriodePendaftaran::query()->exists();

        $query = trim((string) $request->query('q', ''));
        $searchResults = $query !== '' ? $this->queryPublicSubmissions($query) : collect();

        return view('landing', [
            'contents' => $contents,
            'pakets' => $pakets,
            'activePeriode' => $activePeriode,
            'hasAnyPeriode' => $hasAnyPeriode,
            'initialQuery' => $query,
            'searchResults' => $searchResults,
        ]);
    }

    public function search(Request $request): JsonResponse|RedirectResponse
    {
        $query = trim((string) $request->query('q', ''));
        $results = $query !== '' ? $this->queryPublicSubmissions($query) : collect();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'query' => $query,
                'data' => $results->values(),
            ]);
        }

        return redirect()->route('landing', $query !== '' ? ['q' => $query] : []);
    }

    /**
     * Query public submission status strictly returning only Nama, NPM, and Status Pengajuan.
     *
     * @return Collection<int, array{nama: string, npm: string, status: string}>
     */
    private function queryPublicSubmissions(string $query): Collection
    {
        return Pendaftaran::query()
            ->with([
                'mahasiswa:sipas_mahasiswa_id,sipas_user_id,sipas_mahasiswa_npm',
                'mahasiswa.user:sipas_user_id,sipas_user_nama',
                'status:sipas_status_id,sipas_status_nama',
            ])
            ->whereHas('mahasiswa', function ($q) use ($query) {
                $q->where('sipas_mahasiswa_npm', 'like', "%{$query}%")
                    ->orWhereHas('user', function ($uq) use ($query) {
                        $uq->where('sipas_user_nama', 'like', "%{$query}%");
                    });
            })
            ->orderByDesc('sipas_pendaftaran_diubah_pada')
            ->limit(25)
            ->get()
            ->map(fn (Pendaftaran $pendaftaran): array => [
                'nama' => (string) ($pendaftaran->mahasiswa?->user?->sipas_user_nama ?? '-'),
                'npm' => (string) ($pendaftaran->mahasiswa?->sipas_mahasiswa_npm ?? '-'),
                'status' => (string) ($pendaftaran->status?->sipas_status_nama ?? 'Menunggu'),
            ]);
    }
}
