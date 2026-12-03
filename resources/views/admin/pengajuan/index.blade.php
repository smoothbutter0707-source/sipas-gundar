@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'pengajuan',
])

@section('title', 'Daftar Pengajuan – SIPAS')
@section('page_title', 'Daftar Pengajuan')

@section('content')
@php
    $role = $role ?? 'admin';
    $indexRoute = $role === 'super-admin' ? 'super-admin.pengajuan.index' : 'admin.pengajuan.index';
    $detailRoute = $role === 'super-admin' ? 'super-admin.pengajuan.show' : 'admin.pengajuan.show';
    $filters = $filters ?? ['q' => '', 'status' => '', 'angkatan' => '', 'kategori' => '', 'waktu' => '', 'sort_by' => 'tanggal', 'sort_dir' => 'desc'];
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Daftar Pengajuan</h2>
        <p class="mt-1 text-sm text-slate-600">Cari, filter, dan periksa seluruh pengajuan sidang mahasiswa.</p>
    </div>

    {{-- Filter & Search Card --}}
    <form action="{{ route($indexRoute) }}" method="GET" class="sipas-card p-5 space-y-3.5">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1 max-w-md">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                </svg>
                <input id="admin-pengajuan-search" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau NPM" class="sipas-input pl-10">
            </div>
            <button id="admin-pengajuan-search-btn" type="submit" class="sipas-btn-primary px-8 shrink-0">
                Cari
            </button>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <select id="filter-status" name="status" onchange="this.form.submit()" class="sipas-select">
                <option value="">Semua status</option>
                @foreach (['Menunggu', 'Diproses', 'Perlu Perbaikan', 'Selesai'] as $st)
                    <option value="{{ $st }}" {{ $filters['status'] === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>

            <input id="filter-angkatan" type="text" name="angkatan" value="{{ $filters['angkatan'] }}" placeholder="Angkatan" class="sipas-input">

            <select id="filter-kategori" name="kategori" onchange="this.form.submit()" class="sipas-select">
                <option value="">Semua kategori</option>
                @foreach (['Persyaratan terpenuhi', 'Kendala berkas', 'Kendala cicilan', 'Kendala nilai'] as $kat)
                    <option value="{{ $kat }}" {{ $filters['kategori'] === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                @endforeach
            </select>

            <select id="filter-waktu" name="waktu" onchange="this.form.submit()" class="sipas-select">
                <option value="">Semua waktu</option>
                <option value="7" {{ $filters['waktu'] === '7' ? 'selected' : '' }}>7 hari terakhir</option>
                <option value="30" {{ $filters['waktu'] === '30' ? 'selected' : '' }}>30 hari terakhir</option>
            </select>
        </div>

        <div class="flex flex-wrap gap-3">
            <select id="sort-by" name="sort_by" onchange="this.form.submit()" class="sipas-select w-auto min-w-[160px]">
                <option value="tanggal" {{ $filters['sort_by'] === 'tanggal' ? 'selected' : '' }}>Urut: Tanggal</option>
                <option value="nama" {{ $filters['sort_by'] === 'nama' ? 'selected' : '' }}>Urut: Nama</option>
                <option value="npm" {{ $filters['sort_by'] === 'npm' ? 'selected' : '' }}>Urut: NPM</option>
            </select>

            <select id="sort-dir" name="sort_dir" onchange="this.form.submit()" class="sipas-select w-auto min-w-[140px]">
                <option value="desc" {{ $filters['sort_dir'] === 'desc' ? 'selected' : '' }}>Terbaru</option>
                <option value="asc" {{ $filters['sort_dir'] === 'asc' ? 'selected' : '' }}>Terlama</option>
            </select>
        </div>
    </form>

    {{-- Submissions Table --}}
    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">No</th>
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">NPM</th>
                        <th class="px-5 py-4">Angkatan</th>
                        <th class="px-5 py-4">Jalur</th>
                        <th class="px-5 py-4">Jenis Sidang</th>
                        <th class="px-5 py-4">Tanggal</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-pengajuan-tbody" class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($submissions as $idx => $item)
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-3.5 text-slate-500">{{ ($submissions->firstItem() ?? 1) + $idx }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $item->mahasiswa?->user?->sipas_user_nama ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->mahasiswa?->sipas_mahasiswa_npm ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->sipas_pendaftaran_jalur }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->sipas_pendaftaran_kategori_sidang }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $item->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y') ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap"><x-status-badge :status="$item->status?->sipas_status_nama ?? 'Menunggu'" /></td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route($detailRoute, $item) }}" class="font-semibold text-[#3B2E8A] hover:underline">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Belum ada pengajuan sidang yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination Footer --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs sm:text-sm text-slate-600">
        <div id="admin-pengajuan-count">
            Menampilkan {{ $submissions->count() }} dari {{ $submissions->total() }} pengajuan – Halaman {{ $submissions->currentPage() }} / {{ $submissions->lastPage() }}
        </div>
        <div class="flex items-center gap-3">
            @if ($submissions->onFirstPage())
                <span class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Sebelumnya</span>
            @else
                <a href="{{ $submissions->previousPageUrl() }}" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">Sebelumnya</a>
            @endif

            @if ($submissions->hasMorePages())
                <a href="{{ $submissions->nextPageUrl() }}" class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm">Berikutnya</a>
            @else
                <span class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Berikutnya</span>
            @endif
        </div>
    </div>
</div>
@endsection
