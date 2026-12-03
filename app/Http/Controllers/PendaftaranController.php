<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mahasiswa\StorePendaftaranRequest;
use App\Models\PaketSidang;
use App\Models\Pendaftaran;
use App\Services\PendaftaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PendaftaranController extends Controller
{
    public function __construct(
        private readonly PendaftaranService $pendaftaranService,
    ) {}

    public function index(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $submissions = $mahasiswa
            ? $mahasiswa->pendaftaran()
                ->with(['status', 'paket'])
                ->orderByDesc('sipas_pendaftaran_tanggal_daftar')
                ->paginate(10)
            : collect();

        return view('mahasiswa.pengajuan.index', [
            'submissions' => $submissions,
            'activePeriode' => $this->pendaftaranService->getActivePeriode(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $activePeriode = $this->pendaftaranService->getActivePeriode();

        if ($activePeriode === null) {
            return redirect()
                ->route('mahasiswa.pengajuan.index')
                ->with('error', 'Pendaftaran sidang belum dibuka atau periode pendaftaran saat ini telah ditutup.');
        }

        $user = $request->user()->load('mahasiswa');
        $pakets = PaketSidang::query()
            ->where('sipas_paket_aktif', true)
            ->orderBy('sipas_paket_id')
            ->get();

        return view('mahasiswa.pengajuan.create', [
            'user' => $user,
            'mahasiswa' => $user->mahasiswa,
            'pakets' => $pakets,
            'activePeriode' => $activePeriode,
        ]);
    }

    public function store(StorePendaftaranRequest $request): RedirectResponse
    {
        $pendaftaran = $this->pendaftaranService->createSubmission(
            $request->user(),
            $request->validated(),
            $request->file('files', [])
        );

        return redirect()
            ->route('mahasiswa.riwayat.show', $pendaftaran)
            ->with('success', "Pengajuan pendaftaran sidang {$pendaftaran->kode_pengajuan} berhasil dikirim.");
    }

    public function riwayat(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        $riwayat = $mahasiswa
            ? $mahasiswa->pendaftaran()
                ->with(['status', 'paket'])
                ->orderByDesc('sipas_pendaftaran_tanggal_daftar')
                ->paginate(15)
            : collect();

        return view('mahasiswa.riwayat', [
            'riwayat' => $riwayat,
        ]);
    }

    public function show(Pendaftaran $pendaftaran): View
    {
        $pendaftaran->load([
            'mahasiswa.user',
            'status',
            'paket',
            'berkas' => fn ($q) => $q->orderByDesc('sipas_berkas_versi')->orderByDesc('sipas_berkas_tanggal_upload'),
            'catatan' => fn ($q) => $q->where('sipas_catatan_tampil_ke_mahasiswa', true)->orderByDesc('sipas_catatan_tanggal'),
            'riwayatStatus' => fn ($q) => $q->with(['statusBaru', 'user'])->orderByDesc('sipas_riwayat_waktu'),
        ]);

        Gate::authorize('view', $pendaftaran);

        $latestDocuments = $pendaftaran->berkas
            ->groupBy('sipas_berkas_jenis')
            ->map(fn ($group) => $group->sortByDesc('sipas_berkas_versi')->first())
            ->values();

        $documentHistory = $pendaftaran->berkas
            ->sortByDesc('sipas_berkas_tanggal_upload')
            ->values();

        return view('mahasiswa.detail-pengajuan', [
            'pendaftaran' => $pendaftaran,
            'latestDocuments' => $latestDocuments,
            'documentHistory' => $documentHistory,
        ]);
    }
}
