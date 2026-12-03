@extends('layouts.app', [
    'role' => 'super-admin',
    'activeMenu' => 'kelola-website',
])

@section('title', 'Pengelolaan Periode Pendaftaran – SIPAS')
@section('page_title', 'Periode Pendaftaran')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ route('super-admin.kelola-website') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#3B2E8A] transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Kelola Website
            </a>
            <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Pengelolaan Periode Pendaftaran</h2>
            <p class="mt-1 text-sm text-slate-600">Atur jadwal pembukaan dan penutupan pendaftaran sidang secara otomatis maupun manual.</p>
        </div>

        <form action="{{ route('super-admin.periode.sync') }}" method="POST" class="shrink-0">
            @csrf
            <button type="submit" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">
                Sinkronkan Status Otomatis
            </button>
        </form>
    </div>

    {{-- Form Tambah Periode --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Buat Periode Pendaftaran Baru</h3>

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('super-admin.periode.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="periode-nama" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Nama Periode</label>
                <input id="periode-nama" type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Periode PTA 2026/2027" class="sipas-input">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode-mulai" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Tanggal Mulai</label>
                    <input id="periode-mulai" type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required class="sipas-input">
                </div>
                <div>
                    <label for="periode-akhir" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Tanggal Akhir</label>
                    <input id="periode-akhir" type="date" name="tanggal_akhir" value="{{ old('tanggal_akhir') }}" required class="sipas-input">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="sipas-btn-primary px-8">Simpan Periode</button>
            </div>
        </form>
    </section>

    {{-- Daftar Periode --}}
    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">Nama Periode</th>
                        <th class="px-5 py-4">Tanggal Mulai</th>
                        <th class="px-5 py-4">Tanggal Akhir</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($periodes as $periode)
                        @php
                            $isBelumDibuka = $periode->sipas_periode_status === \App\Models\PeriodePendaftaran::STATUS_BELUM_DIBUKA;
                            $isDitutup = $periode->sipas_periode_status === \App\Models\PeriodePendaftaran::STATUS_DITUTUP;
                            $notExpired = $periode->sipas_periode_tanggal_akhir?->toDateString() >= now('Asia/Jakarta')->toDateString();
                        @endphp
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-4 font-semibold text-slate-900 whitespace-nowrap">{{ $periode->sipas_periode_nama }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $periode->sipas_periode_tanggal_mulai?->translatedFormat('d F Y') }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $periode->sipas_periode_tanggal_akhir?->translatedFormat('d F Y') }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <x-status-badge :status="$periode->sipas_periode_status" />
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @if ($isBelumDibuka || ($isDitutup && $notExpired))
                                        <form action="{{ route('super-admin.periode.open', $periode) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-full border border-emerald-500 bg-emerald-50 px-4 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 cursor-pointer">
                                                Buka Periode
                                            </button>
                                        </form>
                                    @endif

                                    @if (! $isDitutup)
                                        <form action="{{ route('super-admin.periode.close', $periode) }}"
                                              method="POST"
                                              onsubmit="return confirm('Apakah Anda yakin ingin menutup periode ini secara manual? Mahasiswa tidak akan bisa membuat pengajuan baru.');"
                                              class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-full border border-red-400 bg-red-50 px-4 py-1 text-xs font-semibold text-red-700 hover:bg-red-100 cursor-pointer">
                                                Tutup Manual
                                            </button>
                                        </form>
                                    @elseif (! $notExpired)
                                        <span class="text-xs text-slate-400">
                                            {{ $periode->sipas_periode_ditutup_manual ? 'Ditutup Manual' : 'Selesai' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Belum ada periode pendaftaran yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Perubahan Periode --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Riwayat Perubahan Status Periode</h3>
        <div class="space-y-2.5">
            @forelse ($riwayats as $riwayat)
                <div class="rounded-xl border border-[#C7CCF0] px-4 py-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between text-xs sm:text-sm">
                    <div>
                        <span class="font-bold text-slate-900">{{ $riwayat->periode?->sipas_periode_nama ?? '-' }}</span>
                        <span class="text-slate-600">: {{ $riwayat->sipas_riwayat_periode_sebelumnya }} → {{ $riwayat->sipas_riwayat_periode_status_baru }} ({{ $riwayat->sipas_riwayat_periode_keterangan }})</span>
                    </div>
                    <span class="text-xs text-slate-500">
                        {{ $riwayat->sipas_riwayat_periode_tanggal?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB
                        {{ $riwayat->user ? '· '.$riwayat->user->sipas_user_nama : '· Sistem' }}
                    </span>
                </div>
            @empty
                <p class="text-xs sm:text-sm text-slate-500">Belum ada riwayat perubahan status periode.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
