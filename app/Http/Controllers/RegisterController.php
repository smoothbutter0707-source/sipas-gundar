<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterMahasiswaRequest;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function choose(): View
    {
        return view('auth.pilih-registrasi');
    }

    public function show(): View
    {
        return view('auth.registrasi-mahasiswa');
    }

    public function store(RegisterMahasiswaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $user = User::create([
                'sipas_user_nama' => $validated['nama'],
                'sipas_user_email' => $validated['email'],
                'sipas_user_password' => Hash::make($validated['password']),
                'sipas_user_role' => User::ROLE_MAHASISWA,
                'sipas_user_status_verifikasi' => User::STATUS_MENUNGGU,
                'sipas_user_aktif' => true,
            ]);

            Mahasiswa::create([
                'sipas_user_id' => $user->sipas_user_id,
                'sipas_mahasiswa_npm' => $validated['npm'],
                'sipas_mahasiswa_angkatan' => (int) $validated['angkatan'],
            ]);

            LogAktivitas::create([
                'sipas_user_id' => $user->sipas_user_id,
                'sipas_log_aksi' => "Registrasi akun mahasiswa baru (NPM: {$validated['npm']})",
                'sipas_log_waktu' => now(),
            ]);
        });

        return redirect()
            ->route('register.success')
            ->with('success', 'Registrasi akun berhasil dikirim. Silakan tunggu verifikasi oleh Admin.');
    }

    public function success(): View
    {
        return view('auth.akun-berhasil');
    }
}
