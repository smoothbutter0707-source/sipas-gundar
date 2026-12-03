<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Pendaftaran;
use App\Models\Status;
use App\Services\ZipExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly ZipExportService $zipExportService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $angkatan = trim((string) $request->query('angkatan', ''));

        $statusMap = Status::query()->pluck('sipas_status_id', 'sipas_status_nama');

        $stats = [
            ['value' => Mahasiswa::query()->count(), 'label' => 'Total Mahasiswa'],
            ['value' => Pendaftaran::query()->count(), 'label' => 'Total Pengajuan'],
            ['value' => isset($statusMap[Status::MENUNGGU]) ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::MENUNGGU])->count() : 0, 'label' => 'Menunggu'],
            ['value' => isset($statusMap[Status::PERLU_PERBAIKAN]) ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::PERLU_PERBAIKAN])->count() : 0, 'label' => 'Perlu Perbaikan'],
            ['value' => isset($statusMap[Status::DIPROSES]) ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::DIPROSES])->count() : 0, 'label' => 'Diproses'],
            ['value' => isset($statusMap[Status::SELESAI]) ? Pendaftaran::query()->where('sipas_status_id', $statusMap[Status::SELESAI])->count() : 0, 'label' => 'Selesai'],
        ];

        $query = Pendaftaran::query()
            ->with(['mahasiswa.user', 'status', 'paket'])
            ->join('sipas_mahasiswa as mhs', 'sipas_pendaftaran.sipas_mahasiswa_id', '=', 'mhs.sipas_mahasiswa_id')
            ->join('sipas_users as usr', 'mhs.sipas_user_id', '=', 'usr.sipas_user_id')
            ->select('sipas_pendaftaran.*');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('usr.sipas_user_nama', 'like', "%{$search}%")
                    ->orWhere('mhs.sipas_mahasiswa_npm', 'like', "%{$search}%");
            });
        }

        if ($angkatan !== '') {
            $query->where('mhs.sipas_mahasiswa_angkatan', (int) $angkatan);
        }

        $laporanRows = $query
            ->orderByDesc('sipas_pendaftaran.sipas_pendaftaran_tanggal_daftar')
            ->paginate(15)
            ->withQueryString();

        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.laporan', [
            'role' => $roleKey,
            'stats' => $stats,
            'laporanRows' => $laporanRows,
            'filters' => [
                'q' => $search,
                'angkatan' => $angkatan,
            ],
        ]);
    }

    public function exportZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        $angkatan = $request->query('angkatan');

        try {
            $archive = $this->zipExportService->createExportArchive(
                $angkatan !== null ? (string) $angkatan : null
            );

            return response()
                ->download($archive['path'], $archive['filename'])
                ->deleteFileAfterSend(true);
        } catch (ValidationException $e) {
            return back()->with('error', $e->validator->errors()->first());
        }
    }
}
