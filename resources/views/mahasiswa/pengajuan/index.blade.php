@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'pengajuan',
])

@section('title', 'Pengajuan Sidang – SIPAS')
@section('page_title', 'Pengajuan Sidang')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Pengajuan Sidang</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola pengajuan pendaftaran sidang sarjana Anda.</p>
        </div>

        @if ($activePeriode ?? null)
            <a href="{{ route('mahasiswa.pengajuan.create') }}" class="sipas-btn-primary shrink-0">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                </svg>
                Ajukan Sidang
            </a>
        @else
            <span class="sipas-btn-primary shrink-0 opacity-50 cursor-not-allowed" title="Periode pendaftaran sedang ditutup">
                Ajukan Sidang
            </span>
        @endif
    </div>

    @if (! ($activePeriode ?? null))
        <div class="rounded-xl border border-[#FDE68A] bg-[#FEF3C7]/60 px-4 py-3 text-xs sm:text-sm text-[#B45309]">
            Pendaftaran sidang baru saat ini ditutup. Anda tetap dapat memantau dan memperbaiki berkas pada pengajuan yang sudah ada.
        </div>
    @endif

    <div class="space-y-4">
        @forelse ($submissions as $item)
            <div class="sipas-card p-5 sm:px-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="text-base font-bold text-[#3B2E8A]">{{ $item->kode_pengajuan }}</div>
                    <div class="mt-1 text-xs sm:text-sm text-slate-500">
                        {{ $item->sipas_pendaftaran_kategori_sidang }} – Jalur {{ $item->sipas_pendaftaran_jalur }} – {{ $item->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB
                    </div>
                </div>

                <div class="flex items-center gap-3 self-start sm:self-center">
                    <x-status-badge :status="$item->status?->sipas_status_nama ?? 'Menunggu'" />
                    <a href="{{ route('mahasiswa.riwayat.show', $item) }}" class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm">
                        Lihat Detail
                    </a>
                </div>
            </div>
        @empty
            <div class="sipas-card p-6 text-center text-xs sm:text-sm text-slate-500">
                Belum ada pengajuan pendaftaran sidang.
            </div>
        @endforelse
    </div>
</div>
@endsection
