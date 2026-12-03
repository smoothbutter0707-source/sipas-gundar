<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pendaftaran;
use App\Services\PemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $angkatan = trim((string) $request->query('angkatan', ''));
        $kategoriFilter = trim((string) $request->query('kategori', ''));
        $waktuFilter = trim((string) $request->query('waktu', ''));
        $sortBy = (string) $request->query('sort_by', 'tanggal');
        $sortDir = $request->query('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Pendaftaran::query()
            ->with([
                'mahasiswa.user',
                'status',
                'catatan' => fn ($q) => $q->orderByDesc('sipas_catatan_tanggal'),
            ])
            ->join('sipas_mahasiswa as mhs', 'sipas_pendaftaran.sipas_mahasiswa_id', '=', 'mhs.sipas_mahasiswa_id')
            ->join('sipas_users as usr', 'mhs.sipas_user_id', '=', 'usr.sipas_user_id')
            ->select('sipas_pendaftaran.*');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('usr.sipas_user_nama', 'like', "%{$search}%")
                    ->orWhere('mhs.sipas_mahasiswa_npm', 'like', "%{$search}%");
            });
        }

        if ($statusFilter !== '') {
            $query->whereHas('status', function ($q) use ($statusFilter) {
                $q->where('sipas_status_nama', $statusFilter);
            });
        }

        if ($angkatan !== '') {
            $query->where('mhs.sipas_mahasiswa_angkatan', (int) $angkatan);
        }

        if ($kategoriFilter !== '') {
            $normalizedKategori = PemeriksaanService::normalizeKategori($kategoriFilter);
            $query->whereHas('catatan', function ($q) use ($normalizedKategori) {
                $q->where('sipas_catatan_kategori', $normalizedKategori);
            });
        }

        if (in_array($waktuFilter, ['7', '30'], true)) {
            $query->where('sipas_pendaftaran.sipas_pendaftaran_diubah_pada', '>=', now()->subDays((int) $waktuFilter));
        }

        match ($sortBy) {
            'nama' => $query->orderBy('usr.sipas_user_nama', $sortDir),
            'npm' => $query->orderBy('mhs.sipas_mahasiswa_npm', $sortDir),
            default => $query->orderBy('sipas_pendaftaran.sipas_pendaftaran_diubah_pada', $sortDir)
                ->orderBy('sipas_pendaftaran.sipas_pendaftaran_id', $sortDir),
        };

        $submissions = $query->paginate(15)->withQueryString();
        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.pengajuan.index', [
            'role' => $roleKey,
            'submissions' => $submissions,
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
                'angkatan' => $angkatan,
                'kategori' => $kategoriFilter,
                'waktu' => $waktuFilter,
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
            ],
        ]);
    }

    public function show(Request $request, Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load([
            'mahasiswa.user',
            'status',
            'paket',
            'diubahOleh',
            'berkas' => fn ($q) => $q->orderByDesc('sipas_berkas_versi')->orderByDesc('sipas_berkas_tanggal_upload'),
            'catatan' => fn ($q) => $q->with('user')->orderByDesc('sipas_catatan_tanggal'),
            'riwayatStatus' => fn ($q) => $q->with(['statusBaru', 'user'])->orderByDesc('sipas_riwayat_waktu'),
        ]);

        $latestDocuments = $pendaftaran->berkas
            ->groupBy('sipas_berkas_jenis')
            ->map(fn ($group) => $group->sortByDesc('sipas_berkas_versi')->first())
            ->values();

        $documentHistory = $pendaftaran->berkas
            ->sortByDesc('sipas_berkas_tanggal_upload')
            ->values();

        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.pengajuan.show', [
            'role' => $roleKey,
            'pendaftaran' => $pendaftaran,
            'latestDocuments' => $latestDocuments,
            'documentHistory' => $documentHistory,
        ]);
    }
}
