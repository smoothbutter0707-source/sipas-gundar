<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreAdminRequest;
use App\Http\Requests\SuperAdmin\UpdateAdminRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ManajemenAdminController extends Controller
{
    public function index(): View
    {
        $admins = User::query()
            ->where('sipas_user_role', User::ROLE_ADMIN)
            ->orderByDesc('created_at')
            ->orderByDesc('sipas_user_id')
            ->get();

        return view('super-admin.manajemen-admin', [
            'admins' => $admins,
        ]);
    }

    public function store(StoreAdminRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $admin = User::create([
                'sipas_user_nama' => $validated['nama'],
                'sipas_user_email' => $validated['email'],
                'sipas_user_password' => Hash::make($validated['password']),
                'sipas_user_role' => User::ROLE_ADMIN,
                'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
                'sipas_user_aktif' => true,
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $request->user()->sipas_user_id,
                'sipas_log_aksi' => "Menambahkan akun Admin baru: {$admin->sipas_user_nama} ({$admin->sipas_user_email})",
                'sipas_log_waktu' => now(),
            ]);
        });

        return redirect()
            ->route('super-admin.manajemen-admin')
            ->with('success', 'Akun Admin baru berhasil ditambahkan.');
    }

    public function update(UpdateAdminRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        $validated = $request->validated();

        DB::transaction(function () use ($request, $user, $validated): void {
            $user->update([
                'sipas_user_nama' => $validated['nama'],
                'sipas_user_email' => $validated['email'],
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $request->user()->sipas_user_id,
                'sipas_log_aksi' => "Memperbarui data Admin: {$user->sipas_user_nama} ({$user->sipas_user_email})",
                'sipas_log_waktu' => now(),
            ]);
        });

        return redirect()
            ->route('super-admin.manajemen-admin')
            ->with('success', 'Data akun Admin berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        $newStatus = ! $user->sipas_user_aktif;

        DB::transaction(function () use ($request, $user, $newStatus): void {
            $user->update([
                'sipas_user_aktif' => $newStatus,
            ]);

            $label = $newStatus ? 'Mengaktifkan' : 'Menonaktifkan';
            LogAktivitas::create([
                'sipas_user_id' => $request->user()->sipas_user_id,
                'sipas_log_aksi' => "{$label} akun Admin: {$user->sipas_user_nama} ({$user->sipas_user_email})",
                'sipas_log_waktu' => now(),
            ]);
        });

        $message = $newStatus
            ? "Akun Admin {$user->sipas_user_nama} berhasil diaktifkan kembali."
            : "Akun Admin {$user->sipas_user_nama} berhasil dinonaktifkan.";

        return redirect()
            ->route('super-admin.manajemen-admin')
            ->with('success', $message);
    }
}
