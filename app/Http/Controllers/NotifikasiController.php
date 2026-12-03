<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = Notifikasi::query()
            ->where('sipas_user_id', $user->sipas_user_id)
            ->orderByDesc('sipas_notifikasi_tanggal')
            ->orderByDesc('sipas_notifikasi_id')
            ->paginate(10);

        $unreadCount = Notifikasi::query()
            ->where('sipas_user_id', $user->sipas_user_id)
            ->where('sipas_notifikasi_sudah_dibaca', false)
            ->count();

        return view('mahasiswa.notifikasi', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, Notifikasi $notifikasi): JsonResponse|RedirectResponse
    {
        abort_unless($notifikasi->sipas_user_id === $request->user()->sipas_user_id, 403);

        if (! $notifikasi->sipas_notifikasi_sudah_dibaca) {
            $notifikasi->update(['sipas_notifikasi_sudah_dibaca' => true]);
        }

        if ($request->expectsJson() || $request->ajax()) {
            $unreadCount = Notifikasi::query()
                ->where('sipas_user_id', $request->user()->sipas_user_id)
                ->where('sipas_notifikasi_sudah_dibaca', false)
                ->count();

            return response()->json([
                'message' => 'Notifikasi ditandai sudah dibaca.',
                'unreadCount' => $unreadCount,
            ]);
        }

        return redirect()
            ->route('mahasiswa.notifikasi')
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
