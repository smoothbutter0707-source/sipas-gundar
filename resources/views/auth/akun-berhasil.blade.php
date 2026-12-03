@extends('layouts.auth', ['activeAuthTab' => 'register'])

@section('title', 'Akun Berhasil Dibuat – SIPAS Universitas Gunadarma')

@section('content')
<div class="sipas-card p-8 sm:p-10 text-center">
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full text-[#FFBE0B]">
        <svg class="h-11 w-11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="9"/>
            <polyline points="12 7 12 12 15 14" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

    <h2 class="mt-3 text-2xl sm:text-[28px] font-bold text-[#3B2E8A] tracking-tight">Akun Berhasil Dibuat</h2>
    <p class="mt-1.5 text-sm text-slate-600">{{ session('success', 'Silahkan tunggu proses verifikasi oleh Admin!') }}</p>

    <div class="mt-7">
        <a href="{{ route('login') }}" class="sipas-btn-primary w-full py-3">
            Kembali ke halaman masuk
        </a>
    </div>
</div>
@endsection
