<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePemeriksaanRequest;
use App\Http\Requests\Admin\UpdateBerkasStatusRequest;
use App\Models\Berkas;
use App\Models\Pendaftaran;
use App\Services\PemeriksaanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PemeriksaanController extends Controller
{
    public function __construct(
        private readonly PemeriksaanService $pemeriksaanService,
    ) {}

    public function startReview(Request $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $this->pemeriksaanService->startReview($pendaftaran, $request->user());

        $routeName = $request->user()->isSuperAdmin()
            ? 'super-admin.pengajuan.show'
            : 'admin.pengajuan.show';

        return redirect()
            ->route($routeName, $pendaftaran)
            ->with('success', "Status pengajuan {$pendaftaran->kode_pengajuan} diubah menjadi Diproses.");
    }

    public function updateBerkas(
        UpdateBerkasStatusRequest $request,
        Pendaftaran $pendaftaran,
        Berkas $berkas
    ): JsonResponse|RedirectResponse {
        $hasilInput = strtolower(trim((string) $request->validated('hasil')));
        $hasil = match ($hasilInput) {
            'lengkap' => Berkas::HASIL_LENGKAP,
            'tidak_lengkap', 'tidak lengkap' => Berkas::HASIL_TIDAK_LENGKAP,
            default => Berkas::HASIL_BELUM_DIPERIKSA,
        };

        $updated = $this->pemeriksaanService->updateBerkasStatus(
            $pendaftaran,
            $berkas,
            $hasil,
            $request->validated('catatan'),
            $request->user()
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => "Status berkas {$updated->sipas_berkas_jenis} diperbarui menjadi {$updated->sipas_berkas_hasil}.",
                'berkas_id' => $updated->sipas_berkas_id,
                'hasil' => $updated->sipas_berkas_hasil,
            ]);
        }

        $routeName = $request->user()->isSuperAdmin()
            ? 'super-admin.pengajuan.show'
            : 'admin.pengajuan.show';

        return redirect()
            ->route($routeName, $pendaftaran)
            ->with('success', "Status berkas {$updated->sipas_berkas_jenis} berhasil disimpan.");
    }

    public function storeHasil(StorePemeriksaanRequest $request, Pendaftaran $pendaftaran): RedirectResponse
    {
        $updated = $this->pemeriksaanService->storeHasil(
            $pendaftaran,
            $request->validated(),
            $request->user()
        );

        $routeName = $request->user()->isSuperAdmin()
            ? 'super-admin.pengajuan.show'
            : 'admin.pengajuan.show';

        return redirect()
            ->route($routeName, $updated)
            ->with('success', "Hasil pemeriksaan berhasil disimpan. Status pengajuan: {$updated->status?->sipas_status_nama}.");
    }
}
