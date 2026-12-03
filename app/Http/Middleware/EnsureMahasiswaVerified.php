<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class EnsureMahasiswaVerified
{
    /**
     * Ensure Mahasiswa account verification status is Aktif before accessing submission features.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->sipas_user_role !== User::ROLE_MAHASISWA) {
            abort(403, 'Halaman ini hanya dapat diakses oleh Mahasiswa.');
        }

        if ($user->sipas_user_status_verifikasi !== User::STATUS_AKTIF) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akun mahasiswa Anda belum aktif. Silakan tunggu verifikasi Admin.',
                ], 403);
            }

            if (Route::has('mahasiswa.status-verifikasi')) {
                return redirect()
                    ->route('mahasiswa.status-verifikasi')
                    ->with('error', 'Akun Anda belum berstatus Aktif untuk mengakses layanan pendaftaran sidang.');
            }

            abort(403, 'Akun mahasiswa Anda belum berstatus Aktif.');
        }

        return $next($request);
    }
}
