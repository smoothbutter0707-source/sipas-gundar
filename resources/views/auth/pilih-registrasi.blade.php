@extends('layouts.auth', ['activeAuthTab' => 'register'])

@section('title', 'Pilih Registrasi – SIPAS Universitas Gunadarma')

@section('content')
<div class="sipas-card p-7 sm:p-9">
    <h2 class="text-2xl sm:text-[28px] font-bold text-[#3B2E8A] tracking-tight">Pilih Registrasi</h2>
    <p class="mt-1 text-sm text-slate-600">Pilih salah satu sebagai apa Anda mendaftar.</p>

    <div class="mt-6 space-y-3.5">
        <a href="{{ route('register.mahasiswa') }}"
           class="flex w-full items-center justify-center rounded-full border border-[#3B2E8A]/45 bg-white px-6 py-3 text-sm font-semibold text-slate-900 transition hover:border-[#3B2E8A] hover:bg-[#F4F5FC]">
            Daftar Sebagai Mahasiswa
        </a>
        <a href="{{ route('register.admin') }}"
           class="flex w-full items-center justify-center rounded-full border border-[#3B2E8A]/45 bg-white px-6 py-3 text-sm font-semibold text-slate-900 transition hover:border-[#3B2E8A] hover:bg-[#F4F5FC]">
            Daftar Sebagai Admin
        </a>
    </div>
</div>
@endsection
