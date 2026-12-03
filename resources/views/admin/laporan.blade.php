@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'laporan',
])

@section('title', 'Laporan Pendaftaran – SIPAS')
@section('page_title', 'Laporan')

@section('content')
@php
    $role = $role ?? 'admin';
    $indexRoute = $role === 'super-admin' ? 'super-admin.laporan' : 'admin.laporan';
    $exportRoute = $role === 'super-admin' ? 'super-admin.laporan.export-zip' : 'admin.laporan.export-zip';
    $filters = $filters ?? ['q' => '', 'angkatan' => ''];
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Laporan Pendaftaran</h2>
        <p class="mt-1 text-sm text-slate-600">Ringkasan dan rekap pengajuan sidang, termasuk ekspor berkas ZIP.</p>
    </div>

    {{-- 6 Stat Cards --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($stats as $stat)
            <div class="sipas-card px-4 py-4 text-center">
                <div class="text-xl font-bold text-slate-900">{{ $stat['value'] }}</div>
                <div class="mt-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Ekspor Berkas ZIP Card --}}
    <section class="sipas-card p-6">
        <h3 class="text-base font-bold text-[#3B2E8A]">Ekspor Berkas Persyaratan (ZIP)</h3>
        <p class="mt-1 text-sm text-slate-700">Angkatan (kosongkan untuk semua)</p>

        <form action="{{ route($exportRoute) }}" method="GET" class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
            <input id="zip-angkatan" type="text" name="angkatan" value="{{ $filters['angkatan'] }}" placeholder="Contoh: 2021" class="sipas-input sm:max-w-xs">
            <button id="btn-unduh-zip" type="submit" class="sipas-btn-gold px-7 shrink-0">
                Unduh Berkas ZIP
            </button>
        </form>
    </section>

    {{-- Search + Angkatan Filter --}}
    <form action="{{ route($indexRoute) }}" method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="7"/>
                <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
            </svg>
            <input id="laporan-search" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau NPM" class="sipas-input pl-10 rounded-full">
        </div>
        <button id="laporan-search-btn" type="submit" class="sipas-btn-primary px-8 shrink-0">Cari</button>
        <input id="laporan-angkatan" type="text" name="angkatan" value="{{ $filters['angkatan'] }}" placeholder="Filter angkatan (cth.2021)" class="sipas-input sm:max-w-[230px] rounded-full">
    </form>

    {{-- Table --}}
    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">NPM</th>
                        <th class="px-5 py-4">Dosen Pembimbing</th>
                        <th class="px-5 py-4">Jenis Sidang</th>
                        <th class="px-5 py-4">Judul</th>
                        <th class="px-5 py-4">Angkatan</th>
                        <th class="px-5 py-4">Status</th>
                    </tr>
                </thead>
                <tbody id="laporan-tbody" class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($laporanRows as $row)
                        @php
                            $judulAtauPaket = $row->sipas_pendaftaran_kategori_sidang === \App\Models\Pendaftaran::KATEGORI_KOMPREHENSIF
                                ? ($row->sipas_pendaftaran_paket_snapshot['nama'] ?? $row->paket?->sipas_paket_nama ?? '-')
                                : ($row->sipas_pendaftaran_judul ?? '-');
                        @endphp
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $row->mahasiswa?->user?->sipas_user_nama ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $row->mahasiswa?->sipas_mahasiswa_npm ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $row->sipas_pendaftaran_dosen_pembimbing ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $row->sipas_pendaftaran_kategori_sidang }}</td>
                            <td class="px-5 py-3.5">{{ $judulAtauPaket }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $row->mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap"><x-status-badge :status="$row->status?->sipas_status_nama ?? 'Menunggu'" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Tidak ada data laporan pengajuan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination Footer --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs sm:text-sm text-slate-600">
        <div id="laporan-count">
            Menampilkan {{ $laporanRows->count() }} dari {{ $laporanRows->total() }} pengajuan – Halaman {{ $laporanRows->currentPage() }} / {{ $laporanRows->lastPage() }}
        </div>
        <div class="flex items-center gap-3">
            @if ($laporanRows->onFirstPage())
                <span class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Sebelumnya</span>
            @else
                <a href="{{ $laporanRows->previousPageUrl() }}" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">Sebelumnya</a>
            @endif

            @if ($laporanRows->hasMorePages())
                <a href="{{ $laporanRows->nextPageUrl() }}" class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm">Berikutnya</a>
            @else
                <span class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Berikutnya</span>
            @endif
        </div>
    </div>
</div>
@endsection
