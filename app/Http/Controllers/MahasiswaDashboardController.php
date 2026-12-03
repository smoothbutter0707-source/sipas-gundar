<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MahasiswaDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('mahasiswa');
        $mahasiswa = $user->mahasiswa;

        $latestPendaftaran = $mahasiswa?->pendaftaran()
            ->with([
                'status',
                'paket',
                'berkas',
                'riwayatStatus' => fn ($q) => $q->with(['statusBaru', 'user'])->orderByDesc('sipas_riwayat_waktu'),
            ])
            ->orderByDesc('sipas_pendaftaran_tanggal_daftar')
            ->first();

        $perbaikanCount = 0;
        if ($latestPendaftaran !== null) {
            $perbaikanCount = $latestPendaftaran->berkas
                ->groupBy('sipas_berkas_jenis')
                ->map(fn ($group) => $group->sortByDesc('sipas_berkas_versi')->first())
                ->where('sipas_berkas_hasil', Berkas::HASIL_TIDAK_LENGKAP)
                ->count();
        }

        return view('mahasiswa.dashboard', [
            'user' => $user,
            'mahasiswa' => $mahasiswa,
            'latestPendaftaran' => $latestPendaftaran,
            'perbaikanCount' => $perbaikanCount,
        ]);
    }

    public function verificationStatus(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load('mahasiswa');

        if ($user->sipas_user_status_verifikasi === User::STATUS_AKTIF) {
            return redirect()->route('mahasiswa.dashboard');
        }

        return view('mahasiswa.status-verifikasi', [
            'user' => $user,
        ]);
    }
}
