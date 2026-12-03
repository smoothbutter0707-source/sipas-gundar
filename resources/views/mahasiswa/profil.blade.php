@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'profil',
    'unreadCount' => 2,
])

@section('title', 'Profil Pengguna – SIPAS')
@section('page_title', 'Profil')

@section('content')
@php
    $user = $user ?? auth()->user();
    $mahasiswa = $mahasiswa ?? $user?->mahasiswa;
    $nama = $user?->sipas_user_nama ?? '-';
    $email = $user?->sipas_user_email ?? '-';
    $npm = $mahasiswa?->sipas_mahasiswa_npm ?? '-';
    $angkatan = $mahasiswa?->sipas_mahasiswa_angkatan ?? '-';
    $initial = strtoupper(mb_substr($nama, 0, 1));
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Profil Pengguna</h2>
        <p class="mt-1 text-sm text-slate-600">Informasi profil bersifat read-only dan hanya menampilkan pengguna yang sedang login.</p>
    </div>

    <div class="sipas-card p-6 sm:p-8">
        {{-- Profile Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex h-20 w-20 items-center justify-center rounded-full bg-[#DCE0FA] text-3xl font-bold text-[#3B2E8A]">
                    {{ $initial }}
                </div>
                <div class="mt-4">
                    <div id="profil-display-name" class="text-base font-bold text-[#3B2E8A]">{{ $nama }}</div>
                    <div class="text-sm text-slate-700">{{ $email }}</div>
                </div>
            </div>

            <span class="inline-flex items-center rounded-full bg-[#FFBE0B] px-5 py-1.5 text-xs sm:text-sm font-bold text-slate-900 self-start">
                Mahasiswa
            </span>
        </div>

        {{-- Profile Read-Only Fields --}}
        <div class="mt-6 space-y-4">
            <div>
                <label for="p-nama" class="block text-sm font-medium text-slate-800 mb-1.5">Nama</label>
                <input id="p-nama" type="text" value="{{ $nama }}" readonly class="sipas-input bg-slate-50/70">
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="p-npm" class="block text-sm font-medium text-slate-800 mb-1.5">NPM</label>
                    <input id="p-npm" type="text" value="{{ $npm }}" readonly class="sipas-input bg-slate-50/70">
                </div>
                <div>
                    <label for="p-angkatan" class="block text-sm font-medium text-slate-800 mb-1.5">Angkatan</label>
                    <input id="p-angkatan" type="text" value="{{ $angkatan }}" readonly class="sipas-input bg-slate-50/70">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="p-prodi" class="block text-sm font-medium text-slate-800 mb-1.5">Program Studi</label>
                    <input id="p-prodi" type="text" value="Sistem Informasi" readonly class="sipas-input bg-slate-50/70">
                </div>
                <div>
                    <label for="p-fakultas" class="block text-sm font-medium text-slate-800 mb-1.5">Fakultas</label>
                    <input id="p-fakultas" type="text" value="Fakultas Ilmu Komputer dan Teknologi Informasi" readonly class="sipas-input bg-slate-50/70">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
