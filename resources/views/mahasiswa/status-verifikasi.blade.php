@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'dashboard',
])

@section('title', 'Status Verifikasi Akun – SIPAS')
@section('page_title', 'Status Verifikasi Akun')

@section('content')
@php
    $user = $user ?? auth()->user();
    $mahasiswa = $user?->mahasiswa;
    $status = $user?->sipas_user_status_verifikasi ?? 'Menunggu Verifikasi';
    $badgeStatus = $status === \App\Models\User::STATUS_MENUNGGU ? 'Menunggu' : $status;
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Status Verifikasi Akun</h2>
        <p class="mt-1 text-sm text-slate-600">Pantau hasil verifikasi akun SIPAS Anda sebelum mengajukan pendaftaran sidang.</p>
    </div>

    <div class="sipas-card p-6 sm:p-8 space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-5">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nomor Registrasi</div>
                <div class="mt-1 text-lg font-bold text-[#3B2E8A]">{{ $user?->kode_registrasi }}</div>
            </div>
            <x-status-badge :status="$badgeStatus" :outline="$status === \App\Models\User::STATUS_DITOLAK" class="px-4 py-1 text-sm" />
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <div class="text-xs font-medium text-slate-400">Nama Lengkap</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $user?->sipas_user_nama }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Email</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $user?->sipas_user_email }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">NPM</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Angkatan</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</div>
            </div>
        </div>

        @if ($status === \App\Models\User::STATUS_MENUNGGU)
            <div class="rounded-xl border border-[#FDE68A] bg-[#FEF3C7]/60 px-4 py-3 text-xs sm:text-sm text-[#B45309]">
                Akun Anda sedang menunggu verifikasi manual oleh Admin Program Studi Sistem Informasi berdasarkan data SIA. Anda dapat mengajukan sidang setelah status berubah menjadi <strong>Aktif</strong>.
            </div>
        @elseif ($status === \App\Models\User::STATUS_DITOLAK)
            <div class="rounded-xl border border-[#FECACA] bg-[#FEE2E2]/70 px-4 py-3 text-xs sm:text-sm text-[#DC2626] space-y-1">
                <div class="font-bold">Registrasi akun Anda ditolak.</div>
                @if ($user?->sipas_user_catatan_verifikasi)
                    <div>Catatan Verifikasi: {{ $user->sipas_user_catatan_verifikasi }}</div>
                @endif
                <div>Silakan hubungi Admin Program Studi Sistem Informasi untuk klarifikasi data akademik Anda.</div>
            </div>
        @endif

        <div class="pt-2 flex flex-wrap items-center gap-3">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="sipas-btn-secondary px-7">Keluar</button>
            </form>
        </div>
    </div>
</div>
@endsection
