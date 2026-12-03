@extends('layouts.auth', ['activeAuthTab' => 'register'])

@section('title', 'Registrasi Admin – SIPAS Universitas Gunadarma')

@section('content')
<div class="sipas-card p-7 sm:p-8">
    <h2 class="text-2xl sm:text-[28px] font-bold text-[#3B2E8A] tracking-tight">Registrasi Admin</h2>
    <p class="mt-1 text-sm text-slate-600">Daftarkan akun admin pengelola pendaftaran sidang. Akun memerlukan aktivasi Super Admin.</p>

    <form action="{{ route('register.success') }}" method="GET" class="mt-5 space-y-4">
        <div>
            <label for="reg-admin-nama" class="block text-sm font-medium text-slate-800 mb-1.5">Nama Lengkap *</label>
            <input id="reg-admin-nama" type="text" name="nama" required placeholder="Contoh: Andi Pratama" class="sipas-input">
        </div>

        <div>
            <label for="reg-admin-nip" class="block text-sm font-medium text-slate-800 mb-1.5">NIP / NIDN *</label>
            <input id="reg-admin-nip" type="text" name="nip" required placeholder="Masukkan NIP atau NIDN" class="sipas-input">
        </div>

        <div>
            <label for="reg-admin-email" class="block text-sm font-medium text-slate-800 mb-1.5">Email Staff *</label>
            <input id="reg-admin-email" type="email" name="email" required placeholder="nama@staff.gunadarma.ac.id" class="sipas-input">
        </div>

        <div>
            <label for="reg-admin-password" class="block text-sm font-medium text-slate-800 mb-1.5">Password *</label>
            <div class="relative">
                <input id="reg-admin-password" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter" class="sipas-input pr-11">
                <button type="button"
                        data-toggle-password="reg-admin-password"
                        aria-label="Tampilkan password"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-500 hover:text-[#3B2E8A] cursor-pointer">
                    <svg data-eye-open class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <svg data-eye-closed class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a3 3 0 0 0 4.24 4.24M9.88 5.09A10.94 10.94 0 0 1 12 5c6.5 0 10 7 10 7a18.5 18.5 0 0 1-4.16 5.14M6.61 6.61A18.5 18.5 0 0 0 2 12s3.5 7 10 7a10.94 10.94 0 0 0 5.39-1.61"/>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit" class="sipas-btn-primary w-full py-3 mt-1">
            Buat Akun
        </button>
    </form>

    <div class="mt-5 border-t border-slate-200 pt-4 text-center text-xs sm:text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-[#3B2E8A] hover:underline">Masuk</a>
    </div>
</div>
@endsection
