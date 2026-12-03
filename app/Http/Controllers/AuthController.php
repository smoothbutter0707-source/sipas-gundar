<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = User::query()
            ->where('sipas_user_email', $request->string('email')->toString())
            ->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->sipas_user_password)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi yang Anda masukkan tidak sesuai.'])
                ->onlyInput('email');
        }

        if (! $user->sipas_user_aktif) {
            return back()
                ->withErrors(['email' => 'Akun Anda telah dinonaktifkan. Silakan hubungi Super Admin.'])
                ->onlyInput('email');
        }

        Auth::login($user);
        $request->session()->regenerate();

        LogAktivitas::create([
            'sipas_user_id' => $user->sipas_user_id,
            'sipas_log_aksi' => 'Login ke sistem SIPAS',
            'sipas_log_waktu' => now(),
        ]);

        return $this->redirectByRole($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            LogAktivitas::create([
                'sipas_user_id' => $user->sipas_user_id,
                'sipas_log_aksi' => 'Logout dari sistem SIPAS',
                'sipas_log_waktu' => now(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem SIPAS.');
    }

    private function redirectByRole(User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->intended(route('super-admin.dashboard'));
        }

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->sipas_user_status_verifikasi !== User::STATUS_AKTIF) {
            return redirect()->route('mahasiswa.status-verifikasi');
        }

        return redirect()->intended(route('mahasiswa.dashboard'));
    }
}
