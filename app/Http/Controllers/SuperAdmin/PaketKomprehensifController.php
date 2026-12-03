<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdatePaketKomprehensifRequest;
use App\Models\LogAktivitas;
use App\Models\PaketSidang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaketKomprehensifController extends Controller
{
    public function edit(): View
    {
        $pakets = PaketSidang::query()
            ->orderBy('sipas_paket_id')
            ->get();

        return view('super-admin.paket-komprehensif', [
            'pakets' => $pakets,
        ]);
    }

    public function update(UpdatePaketKomprehensifRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            foreach ($validated['pakets'] as $paketId => $paketData) {
                $paket = PaketSidang::query()->findOrFail((int) $paketId);
                $materi = array_values(array_map(
                    fn (string $item) => trim($item),
                    $paketData['materi']
                ));

                $paket->update([
                    'sipas_paket_materi' => $materi,
                ]);
            }

            LogAktivitas::create([
                'sipas_user_id' => $request->user()->sipas_user_id,
                'sipas_log_aksi' => 'Memperbarui materi Paket Ujian Komprehensif',
                'sipas_log_waktu' => now(),
            ]);
        });

        return redirect()
            ->route('super-admin.paket-komprehensif')
            ->with('success', 'Perubahan paket materi ujian komprehensif berhasil disimpan.');
    }
}
