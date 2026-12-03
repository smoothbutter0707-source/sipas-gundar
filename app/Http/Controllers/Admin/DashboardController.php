<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Catatan;
use App\Models\Mahasiswa;
use App\Models\Pendaftaran;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $statusMap = Status::query()->pluck('sipas_status_id', 'sipas_status_nama');

        $totalPengajuan = Pendaftaran::query()->count();
        $totalMahasiswa = Mahasiswa::query()->count();
        $totalSelesai = isset($statusMap[Status::SELESAI])
            ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::SELESAI])->count()
            : 0;
        $totalDiproses = isset($statusMap[Status::DIPROSES])
            ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::DIPROSES])->count()
            : 0;

        $mahasiswaPerAngkatan = Mahasiswa::query()
            ->select('sipas_mahasiswa_angkatan as angkatan', DB::raw('COUNT(*) as total'))
            ->groupBy('sipas_mahasiswa_angkatan')
            ->orderByDesc('sipas_mahasiswa_angkatan')
            ->pluck('total', 'angkatan');

        $pengajuanPerAngkatan = Pendaftaran::query()
            ->join('sipas_mahasiswa', 'sipas_pendaftaran.sipas_mahasiswa_id', '=', 'sipas_mahasiswa.sipas_mahasiswa_id')
            ->select('sipas_mahasiswa.sipas_mahasiswa_angkatan as angkatan', DB::raw('COUNT(*) as total'))
            ->groupBy('sipas_mahasiswa.sipas_mahasiswa_angkatan')
            ->pluck('total', 'angkatan');

        $angkatans = $mahasiswaPerAngkatan->keys()
            ->merge($pengajuanPerAngkatan->keys())
            ->unique()
            ->sortDesc()
            ->values();

        $maxBarValue = max(
            1,
            (int) ($mahasiswaPerAngkatan->max() ?? 0),
            (int) ($pengajuanPerAngkatan->max() ?? 0)
        );

        $angkatanData = $angkatans->map(function ($angkatan) use ($mahasiswaPerAngkatan, $pengajuanPerAngkatan, $maxBarValue): array {
            $mhsCount = (int) ($mahasiswaPerAngkatan[$angkatan] ?? 0);
            $pCount = (int) ($pengajuanPerAngkatan[$angkatan] ?? 0);

            return [
                'angkatan' => (string) $angkatan,
                'mahasiswa' => $mhsCount,
                'pengajuan' => $pCount,
                'mPct' => (int) round(($mhsCount / $maxBarValue) * 100),
                'pPct' => (int) round(($pCount / $maxBarValue) * 100),
            ];
        })->all();

        $kategoriRaw = Catatan::query()
            ->where('sipas_catatan_tampil_ke_mahasiswa', true)
            ->select('sipas_catatan_kategori as kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('sipas_catatan_kategori')
            ->pluck('total', 'kategori');

        $donutCounts = [
            'Kendala Berkas' => (int) ($kategoriRaw[Catatan::KATEGORI_KENDALA_BERKAS] ?? 0),
            'Kendala Cicilan' => (int) ($kategoriRaw[Catatan::KATEGORI_CICILAN] ?? 0),
            'Kendala Nilai' => (int) ($kategoriRaw[Catatan::KATEGORI_KENDALA_NILAI] ?? 0),
            'Persyaratan Terpenuhi' => (int) ($kategoriRaw[Catatan::KATEGORI_TERPENUHI] ?? 0),
        ];

        $recentSubmissions = Pendaftaran::query()
            ->with(['mahasiswa.user', 'status'])
            ->orderByDesc('sipas_pendaftaran_tanggal_daftar')
            ->orderByDesc('sipas_pendaftaran_id')
            ->limit(5)
            ->get();

        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.dashboard', [
            'role' => $roleKey,
            'totalPengajuan' => $totalPengajuan,
            'totalMahasiswa' => $totalMahasiswa,
            'totalSelesai' => $totalSelesai,
            'totalDiproses' => $totalDiproses,
            'angkatanData' => $angkatanData,
            'maxBarValue' => $maxBarValue,
            'donutCounts' => $donutCounts,
            'recentSubmissions' => $recentSubmissions,
        ]);
    }
}
