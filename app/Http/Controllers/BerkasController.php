<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BerkasController extends Controller
{
    public function download(Berkas $berkas): StreamedResponse
    {
        $berkas->loadMissing('pendaftaran.mahasiswa');
        Gate::authorize('download', $berkas);

        if (! Storage::disk('local')->exists($berkas->sipas_berkas_file_path)) {
            abort(404, 'Berkas tidak ditemukan di penyimpanan.');
        }

        return Storage::disk('local')->download(
            $berkas->sipas_berkas_file_path,
            $berkas->sipas_berkas_nama_file
        );
    }
}
