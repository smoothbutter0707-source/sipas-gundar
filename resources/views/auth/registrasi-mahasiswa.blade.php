@extends('layouts.auth', ['activeAuthTab' => 'register'])

@section('title', 'Registrasi Mahasiswa – SIPAS Universitas Gunadarma')

@section('content')
<div class="sipas-card shadow-lg p-7 sm:p-8">
    <h2 class="text-2xl sm:text-[28px] font-bold text-[#3B2E8A] tracking-tight">Registrasi Mahasiswa</h2>
    <p class="mt-1 text-sm text-slate-600">Buat akun SIPAS untuk mendaftar sidang sarjana. Semua kolom wajib diisi.</p>

    <form action="{{ route('registrasi.store') }}" method="POST" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="reg-nama" class="block text-sm font-semibold text-indigo-900 mb-1.5">Nama Lengkap *</label>
            <input id="reg-nama" type="text" name="nama" value="{{ old('nama') }}" required placeholder="Sesuai data akademik" class="sipas-input border-indigo-300 @error('nama') border-red-400 @enderror">
            @error('nama')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label for="reg-npm" class="block text-sm font-semibold text-indigo-900 mb-1.5">NPM *</label>
                <input id="reg-npm" type="text" name="npm" value="{{ old('npm') }}" required placeholder="Contoh: 10123123" class="sipas-input border-indigo-300 @error('npm') border-red-400 @enderror">
                @error('npm')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="reg-angkatan" class="block text-sm font-semibold text-indigo-900 mb-1.5">Angkatan *</label>
                <select id="reg-angkatan" name="angkatan" required class="sipas-select border-indigo-300 @error('angkatan') border-red-400 @enderror">
                    <option value="" disabled {{ old('angkatan') ? '' : 'selected' }}>Pilih Angkatan</option>
                    @foreach (range((int) date('Y'), 2018) as $tahun)
                        <option value="{{ $tahun }}" {{ (string) old('angkatan') === (string) $tahun ? 'selected' : '' }}>{{ $tahun }}</option>
                    @endforeach
                </select>
                @error('angkatan')
                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="reg-email" class="block text-sm font-semibold text-indigo-900 mb-1.5">Email Pribadi *</label>
            <input id="reg-email" type="email" name="email" value="{{ old('email') }}" required placeholder="nama@gmail.com" class="sipas-input border-indigo-300 @error('email') border-red-400 @enderror">
            @error('email')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="reg-password" class="block text-sm font-semibold text-indigo-900 mb-1.5">Password *</label>
            <div class="relative">
                <input id="reg-password" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter" class="sipas-input border-indigo-300 pr-11 @error('password') border-red-400 @enderror">
                <button type="button"
                        data-toggle-password="reg-password"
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
            @error('password')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="sipas-btn-primary w-full py-3 mt-1">
            Buat Akun
        </button>
    </form>

    <div class="mt-5 border-t border-slate-200 pt-4 text-center text-xs sm:text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-indigo-900 hover:underline">Masuk</a>
    </div>
</div>
@endsection
