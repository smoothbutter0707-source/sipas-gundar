<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mahasiswa\ReuploadBerkasRequest;
use App\Models\Berkas;
use App\Models\Pendaftaran;
use App\Services\PerbaikanBerkasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PerbaikanBerkasController extends Controller
{
    public function __construct(
        private readonly PerbaikanBerkasService $perbaikanBerkasService,
    ) {}

    public function store(
        ReuploadBerkasRequest $request,
        Pendaftaran $pendaftaran,
        Berkas $berkas
    ): RedirectResponse {
        $berkas->loadMissing('pendaftaran.mahasiswa');
        Gate::authorize('reupload', $berkas);

        $newBerkas = $this->perbaikanBerkasService->reupload(
            $pendaftaran,
            $berkas,
            $request->file('berkas'),
            $request->user()
        );

        return redirect()
            ->route('mahasiswa.riwayat.show', $pendaftaran)
            ->with('success', "Berkas {$newBerkas->sipas_berkas_jenis} versi {$newBerkas->sipas_berkas_versi} berhasil diunggah ulang. Status pengajuan kini Diproses.");
    }
}
