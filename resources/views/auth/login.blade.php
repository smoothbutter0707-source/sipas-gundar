@extends('layouts.auth', ['activeAuthTab' => 'login'])

@section('title', 'Login – SIPAS Universitas Gunadarma')

@section('content')
<div class="sipas-card shadow-lg p-7 sm:p-9">
    <h2 class="text-2xl sm:text-[28px] font-bold text-[#3B2E8A] tracking-tight">Login ke Akun</h2>
    <p class="mt-1 text-sm text-slate-600">Gunakan email terdaftar untuk login.</p>

    @if (session('success'))
        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs sm:text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-2.5 text-xs sm:text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <form id="login-form" action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="login-email" class="block text-sm font-semibold text-indigo-900 mb-1.5">Email</label>
            <input id="login-email"
                   type="email"
                   name="email"
                   value="{{ old('email') }}"
                   required
                   placeholder="nama@student.gunadarma.ac.id"
                   class="sipas-input border-indigo-300 @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="login-password" class="block text-sm font-semibold text-indigo-900 mb-1.5">Kata sandi</label>
            <div class="relative">
                <input id="login-password"
                       type="password"
                       name="password"
                       required
                       placeholder="Masukkan kata sandi"
                       class="sipas-input border-indigo-300 pr-11 @error('password') border-red-400 @enderror">
                <button type="button"
                        data-toggle-password="login-password"
                        aria-label="Tampilkan kata sandi"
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
            <div class="mt-2 flex justify-end">
                <button type="button"
                        onclick="document.getElementById('forgot-password-note').classList.toggle('hidden')"
                        class="text-xs font-semibold text-indigo-900 hover:underline cursor-pointer">
                    Lupa kata sandi?
                </button>
            </div>
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
            <p id="forgot-password-note" class="hidden mt-2 rounded-xl bg-[#F4F5FC] border border-[#C7CCF0] px-3 py-2 text-xs text-slate-600">
                Silakan hubungi Admin Program Studi Sistem Informasi untuk reset kata sandi akun Anda.
            </p>
        </div>

        <button type="submit" class="sipas-btn-primary w-full py-3 mt-2">
            Login
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200 pt-5 text-center text-xs sm:text-sm text-slate-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-indigo-900 hover:underline">Registrasi</a>
    </div>
</div>
@endsection
