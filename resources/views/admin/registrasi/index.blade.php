@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'registrasi',
])

@section('title', 'Daftar Registrasi Mahasiswa – SIPAS')
@section('page_title', 'Daftar Registrasi')

@section('content')
@php
    $filters = $filters ?? ['q' => '', 'status' => '', 'angkatan' => '', 'sort' => 'desc'];
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Daftar Registrasi Mahasiswa</h2>
        <p class="mt-1 text-sm text-slate-600">Periksa identitas mahasiswa berdasarkan data SIA, lalu setujui atau tolak registrasi akun.</p>
    </div>

    {{-- Filter Card --}}
    <form action="{{ route('admin.registrasi.index') }}" method="GET" class="sipas-card p-5 space-y-3.5">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1 max-w-md">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                </svg>
                <input id="reg-search" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama atau NPM" class="sipas-input pl-10">
            </div>
            <button id="reg-search-btn" type="submit" class="sipas-btn-primary px-8 shrink-0">Cari</button>
        </div>

        <div class="flex flex-wrap gap-3">
            <select id="reg-filter-status" name="status" onchange="this.form.submit()" class="sipas-select w-auto min-w-[160px]">
                <option value="">Semua status</option>
                <option value="Menunggu" {{ in_array($filters['status'], ['Menunggu', 'Menunggu Verifikasi'], true) ? 'selected' : '' }}>Menunggu</option>
                <option value="Aktif" {{ $filters['status'] === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="Ditolak" {{ $filters['status'] === 'Ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>

            <select id="reg-filter-angkatan" name="angkatan" onchange="this.form.submit()" class="sipas-select w-auto min-w-[170px]">
                <option value="">Semua angkatan</option>
                @foreach (range((int) date('Y'), 2018) as $tahun)
                    <option value="{{ $tahun }}" {{ (string) $filters['angkatan'] === (string) $tahun ? 'selected' : '' }}>{{ $tahun }}</option>
                @endforeach
            </select>

            <select name="sort" onchange="this.form.submit()" class="sipas-select w-auto min-w-[150px]">
                <option value="desc" {{ $filters['sort'] === 'desc' ? 'selected' : '' }}>Terbaru</option>
                <option value="asc" {{ $filters['sort'] === 'asc' ? 'selected' : '' }}>Terlama</option>
            </select>
        </div>
    </form>

    {{-- Table --}}
    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">No</th>
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">NPM</th>
                        <th class="px-5 py-4">Angkatan</th>
                        <th class="px-5 py-4">Email Pribadi</th>
                        <th class="px-5 py-4">Tanggal daftar</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Aksi</th>
                    </tr>
                </thead>
                <tbody id="reg-tbody" class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($registrations as $idx => $reg)
                        @php
                            $badgeStatus = $reg->sipas_user_status_verifikasi === \App\Models\User::STATUS_MENUNGGU
                                ? 'Menunggu'
                                : $reg->sipas_user_status_verifikasi;
                        @endphp
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-3.5 text-slate-500">{{ ($registrations->firstItem() ?? 1) + $idx }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">{{ $reg->sipas_user_nama }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $reg->mahasiswa?->sipas_mahasiswa_npm ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $reg->mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $reg->sipas_user_email }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">{{ $reg->created_at?->translatedFormat('d F Y') ?? '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <x-status-badge :status="$badgeStatus" :outline="$badgeStatus === 'Ditolak' || $badgeStatus === 'Aktif'" />
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <a href="{{ route('admin.registrasi.show', $reg) }}" class="font-semibold text-[#3B2E8A] hover:underline">
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Belum ada data registrasi mahasiswa yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination Footer --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs sm:text-sm text-slate-600">
        <div id="reg-count">
            Menampilkan {{ $registrations->count() }} dari {{ $registrations->total() }} pendaftar – Halaman {{ $registrations->currentPage() }} / {{ $registrations->lastPage() }}
        </div>
        <div class="flex items-center gap-3">
            @if ($registrations->onFirstPage())
                <span class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Sebelumnya</span>
            @else
                <a href="{{ $registrations->previousPageUrl() }}" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">Sebelumnya</a>
            @endif

            @if ($registrations->hasMorePages())
                <a href="{{ $registrations->nextPageUrl() }}" class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm">Berikutnya</a>
            @else
                <span class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Berikutnya</span>
            @endif
        </div>
    </div>
</div>
@endsection
