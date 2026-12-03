@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'dashboard',
])

@section('title', 'Dashboard Mahasiswa – SIPAS')
@section('page_title', 'Dashboard')

@section('content')
@php
    $user = $user ?? auth()->user();
    $mahasiswa = $mahasiswa ?? $user?->mahasiswa;
    $latest = $latestPendaftaran ?? null;
    $perbaikanCount = $perbaikanCount ?? 0;
@endphp

<div class="space-y-6">
    {{-- Greeting Header --}}
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Selamat datang, {{ $user?->sipas_user_nama }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }} – Sistem Informasi – Angkatan {{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</p>
    </div>

    {{-- Summary KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="sipas-card p-5 text-center">
            <div class="text-xs sm:text-sm font-bold text-[#3B2E8A]">Status Pengajuan</div>
            <div class="mt-3">
                @if ($latest)
                    <x-status-badge :status="$latest->status?->sipas_status_nama ?? 'Menunggu'" class="px-4 py-1 text-sm" />
                @else
                    <span class="text-sm font-semibold text-slate-500">Belum Ada</span>
                @endif
            </div>
        </div>

        <div class="sipas-card p-5 text-center">
            <div class="text-xs sm:text-sm font-bold text-[#3B2E8A]">Jenis Sidang</div>
            <div class="mt-2 text-lg font-bold text-slate-900">{{ $latest?->sipas_pendaftaran_kategori_sidang ?? '-' }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ $latest ? 'Jalur '.$latest->sipas_pendaftaran_jalur : 'Belum ada pengajuan' }}</div>
        </div>

        <div class="sipas-card p-5 text-center">
            <div class="text-xs sm:text-sm font-bold text-[#3B2E8A]">Tanggal Pengajuan</div>
            <div class="mt-2 text-base font-bold text-slate-900">{{ $latest?->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y') ?? '-' }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ $latest?->kode_pengajuan ?? '-' }}</div>
        </div>

        <div class="sipas-card p-5 text-center">
            <div class="text-xs sm:text-sm font-bold text-[#3B2E8A]">Perbaikan Berkas</div>
            <div class="mt-2 text-lg font-bold {{ $perbaikanCount > 0 ? 'text-red-600' : 'text-emerald-700' }}">{{ $perbaikanCount }} Berkas</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ $perbaikanCount > 0 ? 'perlu diunggah ulang' : 'tidak ada yang perlu diperbaiki' }}</div>
        </div>
    </div>

    {{-- Pengajuan Terakhir Card --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A]">Pengajuan Terakhir</h3>
        @if ($latest)
            <p class="mt-1 text-xs text-slate-500">{{ $latest->kode_pengajuan }}, diajukan {{ $latest->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</p>

            <div class="mt-3">
                <x-status-badge :status="$latest->status?->sipas_status_nama ?? 'Menunggu'" />
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="text-xs font-semibold text-[#3B2E8A]">Jalur Pendaftaran</div>
                    <div class="mt-1 text-sm font-bold text-slate-900">{{ $latest->sipas_pendaftaran_jalur }}</div>
                </div>
                <div>
                    <div class="text-xs font-semibold text-[#3B2E8A]">Jenis Sidang</div>
                    <div class="mt-1 text-sm font-bold text-slate-900">{{ $latest->sipas_pendaftaran_kategori_sidang }}</div>
                </div>
                <div>
                    <div class="text-xs font-semibold text-[#3B2E8A]">Dosen Pembimbing</div>
                    <div class="mt-1 text-sm font-bold text-slate-900">{{ $latest->sipas_pendaftaran_dosen_pembimbing ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-xs font-semibold text-[#3B2E8A]">Paket Komprehensif</div>
                    <div class="mt-1 text-sm font-bold text-slate-900">{{ $latest->sipas_pendaftaran_paket_snapshot['nama'] ?? '-' }}</div>
                </div>
            </div>

            <div class="mt-6">
                <a href="{{ route('mahasiswa.riwayat.show', $latest) }}" class="sipas-btn-primary px-7">
                    Lihat Detail
                </a>
            </div>
        @else
            <p class="mt-2 text-sm text-slate-600">Anda belum memiliki pengajuan pendaftaran sidang.</p>
            <div class="mt-5">
                <a href="{{ route('mahasiswa.pengajuan.create') }}" class="sipas-btn-primary px-7">
                    Ajukan Sidang
                </a>
            </div>
        @endif
    </section>

    {{-- Timeline Status Card --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Timeline Status</h3>

        @if ($latest && $latest->riwayatStatus->isNotEmpty())
            <ol class="relative border-l-2 border-slate-200 ml-2 space-y-5">
                @foreach ($latest->riwayatStatus as $riwayat)
                    <li class="pl-5 relative">
                        <span class="absolute -left-[7px] top-1.5 h-3 w-3 rounded-full bg-[#3B2E8A] ring-4 ring-white"></span>
                        <div class="text-sm font-bold text-slate-900">{{ $riwayat->statusBaru?->sipas_status_nama ?? '-' }}</div>
                        <div class="mt-0.5 text-xs text-slate-400">{{ $riwayat->sipas_riwayat_waktu?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB – {{ $riwayat->user?->sipas_user_nama ?? '-' }}</div>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-xs sm:text-sm text-slate-500">Belum ada riwayat perubahan status pengajuan.</p>
        @endif
    </section>
</div>
@endsection
