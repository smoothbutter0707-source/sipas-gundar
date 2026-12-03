@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'profil',
    'unreadCount' => 0,
])

@section('title', 'Profil Pengguna – SIPAS')
@section('page_title', 'Profil')

@section('content')
@php
    $user = $user ?? auth()->user();
    $isSuperAdmin = ($role ?? 'admin') === 'super-admin' || ($user?->isSuperAdmin() ?? false);
    $nama = $user?->sipas_user_nama ?? ($isSuperAdmin ? 'Super Admin' : 'Admin');
    $emailUtama = $user?->sipas_user_email ?? '-';
    $emailSekunder = $user?->sipas_user_email ?? '-';
    $roleLabel = $user?->sipas_user_role ?? ($isSuperAdmin ? 'Super Admin' : 'Admin');
    $initial = strtoupper(mb_substr($nama, 0, 1));
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Profil Pengguna</h2>
        <p class="mt-1 text-sm text-slate-600">Informasi profil bersifat read-only dan hanya menampilkan pengguna yang sedang login.</p>
    </div>

    <div class="sipas-card p-6 sm:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex h-20 w-20 items-center justify-center rounded-full bg-[#DCE0FA] text-3xl font-bold text-[#3B2E8A]">
                    {{ $initial }}
                </div>
                <div class="mt-4">
                    <div class="text-base font-bold text-[#3B2E8A]">{{ $nama }}</div>
                    <div class="text-sm text-slate-700">{{ $emailUtama }}</div>
                </div>
            </div>

            <span class="inline-flex items-center rounded-full bg-[#DCE0FA] border border-[#C7CCF0] px-6 py-1.5 text-xs sm:text-sm font-bold text-[#3B2E8A] self-start">
                {{ $roleLabel }}
            </span>
        </div>

        <div class="mt-7 grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <div class="text-xs font-bold text-slate-800">Nama</div>
                <div class="mt-1 text-sm text-slate-800">{{ $nama }}</div>
            </div>
            <div>
                <div class="text-xs font-bold text-slate-800">Email</div>
                <div class="mt-1 text-sm text-slate-800">{{ $emailSekunder }}</div>
            </div>
            <div>
                <div class="text-xs font-bold text-slate-800">Role</div>
                <div class="mt-1 text-sm text-slate-800">{{ $roleLabel }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
