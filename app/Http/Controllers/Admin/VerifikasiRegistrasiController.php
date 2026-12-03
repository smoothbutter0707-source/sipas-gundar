<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifikasiRegistrasiRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerifikasiRegistrasiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $angkatan = trim((string) $request->query('angkatan', ''));
        $sort = $request->query('sort', 'desc') === 'asc' ? 'asc' : 'desc';

        $normalizedStatus = match ($statusFilter) {
            'Menunggu', 'Menunggu Verifikasi' => User::STATUS_MENUNGGU,
            'Aktif' => User::STATUS_AKTIF,
            'Ditolak' => User::STATUS_DITOLAK,
            default => '',
        };

        $query = User::query()
            ->with('mahasiswa')
            ->where('sipas_user_role', User::ROLE_MAHASISWA);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('sipas_user_nama', 'like', "%{$search}%")
                    ->orWhereHas('mahasiswa', function ($mq) use ($search) {
                        $mq->where('sipas_mahasiswa_npm', 'like', "%{$search}%");
                    });
            });
        }

        if ($normalizedStatus !== '') {
            $query->where('sipas_user_status_verifikasi', $normalizedStatus);
        }

        if ($angkatan !== '') {
            $query->whereHas('mahasiswa', function ($mq) use ($angkatan) {
                $mq->where('sipas_mahasiswa_angkatan', (int) $angkatan);
            });
        }

        $registrations = $query
            ->orderBy('created_at', $sort)
            ->orderBy('sipas_user_id', $sort)
            ->paginate(15)
            ->withQueryString();

        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.registrasi.index', [
            'role' => $roleKey,
            'registrations' => $registrations,
            'filters' => [
                'q' => $search,
                'status' => $statusFilter,
                'angkatan' => $angkatan,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Request $request, User $user): View
    {
        abort_unless($user->isMahasiswa(), 404);

        $user->load('mahasiswa');
        $roleKey = $request->user()->isSuperAdmin() ? 'super-admin' : 'admin';

        return view('admin.registrasi.show', [
            'role' => $roleKey,
            'registrant' => $user,
        ]);
    }

    public function verify(VerifikasiRegistrasiRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isMahasiswa(), 404);

        $validated = $request->validated();
        $newStatus = $validated['tindakan'] === 'setujui'
            ? User::STATUS_AKTIF
            : User::STATUS_DITOLAK;

        DB::transaction(function () use ($request, $user, $validated, $newStatus): void {
            $user->update([
                'sipas_user_status_verifikasi' => $newStatus,
                'sipas_user_catatan_verifikasi' => $validated['catatan_otomatis'] ?? null,
            ]);

            $npm = $user->mahasiswa?->sipas_mahasiswa_npm ?? '-';
            LogAktivitas::create([
                'sipas_user_id' => $request->user()->sipas_user_id,
                'sipas_log_aksi' => "Verifikasi registrasi mahasiswa {$user->sipas_user_nama} ({$npm}): {$newStatus}",
                'sipas_log_waktu' => now(),
            ]);
        });

        $message = $newStatus === User::STATUS_AKTIF
            ? 'Registrasi mahasiswa berhasil disetujui. Akun kini berstatus Aktif.'
            : 'Registrasi mahasiswa ditolak dan catatan hasil pencocokan telah disimpan.';

        return redirect()
            ->route('admin.registrasi.show', $user)
            ->with('success', $message);
    }
}
