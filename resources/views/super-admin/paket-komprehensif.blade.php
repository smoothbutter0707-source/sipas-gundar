@extends('layouts.app', [
    'role' => 'super-admin',
    'activeMenu' => 'paket-komprehensif',
])

@section('title', 'Pengelolaan Paket Komprehensif – SIPAS')
@section('page_title', 'Paket Komprehensif')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Pengelolaan Paket Komprehensif</h2>
        <p class="mt-1 text-sm text-slate-600">
            Tiga paket ujian Komprehensif, masing-masing berisi tepat tiga materi. Perubahan hanya berlaku pada pengajuan baru — pilihan paket pada pengajuan lama tidak berubah.
        </p>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="paket-komprehensif-form" action="{{ route('super-admin.paket-komprehensif.update') }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        @foreach ($pakets as $paket)
            <section class="sipas-card p-6 sm:p-7 space-y-4">
                <h3 class="text-base font-bold text-[#3B2E8A]">{{ $paket->sipas_paket_nama }}</h3>

                @foreach ($paket->sipas_paket_materi ?? [] as $mIdx => $materi)
                    <div>
                        <label for="paket-{{ $paket->sipas_paket_id }}-materi-{{ $mIdx }}" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">
                            Materi {{ $mIdx + 1 }}
                        </label>
                        <input id="paket-{{ $paket->sipas_paket_id }}-materi-{{ $mIdx }}"
                               type="text"
                               name="pakets[{{ $paket->sipas_paket_id }}][materi][{{ $mIdx }}]"
                               value="{{ old("pakets.{$paket->sipas_paket_id}.materi.{$mIdx}", $materi) }}"
                               required
                               class="sipas-input">
                    </div>
                @endforeach
            </section>
        @endforeach

        <div class="flex items-center justify-between gap-4 pt-1">
            <button type="reset" class="sipas-btn-secondary px-8">Batalkan</button>
            <button type="submit" class="sipas-btn-primary px-9">Simpan</button>
        </div>
    </form>
</div>
@endsection
