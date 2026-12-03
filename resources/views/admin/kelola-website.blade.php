@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'kelola-website',
])

@section('title', 'Pengelolaan Website – SIPAS')
@section('page_title', 'Kelola Website')

@section('content')
@php
    $isSuperAdmin = ($role ?? 'admin') === 'super-admin';
    $contents = $contents ?? collect();
    $getContent = fn (string $key, string $default = ''): string => old($key, (string) ($contents->get($key)?->sipas_landing_content_isi ?? $default));
    $periodeDisplay = $activePeriode ?? $latestPeriode ?? null;
    $periodeStatus = $periodeDisplay?->sipas_periode_status ?? 'Ditutup';
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Pengelolaan Website</h2>
        <p class="mt-1 text-sm text-slate-600">
            {{ $isSuperAdmin
                ? 'Ubah tampilan informasi di halaman depan dan atur pesan periode pendaftaran sidang.'
                : 'Ubah tampilan informasi di halaman depan SIPAS' }}
        </p>
    </div>

    <form id="kelola-website-form" action="{{ route('admin.kelola-website.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($isSuperAdmin)
            {{-- Super Admin Only: Pendaftaran Sidang Schedule Info & Closed Message --}}
            <section class="sipas-card p-6 sm:p-7 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#3B2E8A]">Pendaftaran sidang</h3>
                        <p class="mt-0.5 text-xs sm:text-sm text-slate-600">
                            Saat ditutup, tombol "Login untuk mendaftar" di landing page dinonaktifkan.
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <x-status-badge :status="$periodeStatus" class="px-4 py-1" />
                        <a href="{{ route('super-admin.periode.index') }}" class="sipas-btn-secondary px-4 py-1.5 text-xs">
                            Kelola Jadwal Periode
                        </a>
                    </div>
                </div>

                @if ($periodeDisplay)
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Periode dibuka</label>
                            <input type="date" value="{{ $periodeDisplay->sipas_periode_tanggal_mulai?->format('Y-m-d') }}" readonly class="sipas-input bg-slate-50/70">
                        </div>
                        <div>
                            <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Periode ditutup</label>
                            <input type="date" value="{{ $periodeDisplay->sipas_periode_tanggal_akhir?->format('Y-m-d') }}" readonly class="sipas-input bg-slate-50/70">
                        </div>
                    </div>
                @endif

                <div>
                    <label for="pesan-ditutup" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Pesan saat pendaftaran ditutup</label>
                    <input id="pesan-ditutup" type="text" name="pesan_periode_ditutup" value="{{ $getContent('pesan_periode_ditutup', 'Pendaftaran sidang periode ini telah ditutup. Silakan hubungi admin prodi untuk informasi lebih lanjut.') }}" class="sipas-input">
                </div>
            </section>
        @endif

        {{-- Bagian utama --}}
        <section class="sipas-card p-6 sm:p-7 space-y-4">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A]">Bagian utama</h3>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-600">Teks pertama yang dilihat mahasiswa saat membuka halaman.</p>
            </div>

            <div>
                <label for="web-label-prodi" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Label program studi</label>
                <input id="web-label-prodi" type="text" name="label_prodi" value="{{ $getContent('label_prodi', 'Program Studi Sistem Informasi — Fakultas Ilmu Komputer dan Teknologi Informasi') }}" required class="sipas-input">
            </div>

            <div>
                <label for="web-judul" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Judul</label>
                <input id="web-judul" type="text" name="hero_judul" value="{{ $getContent('hero_judul', 'Selamat Datang di Sistem Pendaftaran Sidang Sistem Informasi!') }}" required class="sipas-input">
            </div>

            <div>
                <label for="web-deskripsi" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Deskripsi</label>
                <textarea id="web-deskripsi" name="hero_deskripsi" rows="2" required class="sipas-input">{{ $getContent('hero_deskripsi', 'Daftar sidang sarjana, unggah berkas persyaratan, dan pantau status pendaftaranmu dalam satu tempat. Masuk dengan email kampus untuk mulai.') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="web-teks-tombol" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Teks Tombol</label>
                    <input id="web-teks-tombol" type="text" name="hero_cta" value="{{ $getContent('hero_cta', 'Login untuk mendaftar') }}" required class="sipas-input">
                </div>
                <div>
                    <label for="web-placeholder" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Placeholder pencarian</label>
                    <input id="web-placeholder" type="text" name="search_placeholder" value="{{ $getContent('search_placeholder', 'Cari Nama atau NPM untuk melihat Riwayat dan Status Pengajuan') }}" required class="sipas-input">
                </div>
            </div>
        </section>

        {{-- Footer --}}
        <section class="sipas-card p-6 sm:p-7 space-y-4">
            <h3 class="text-base font-bold text-[#3B2E8A]">Footer</h3>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="web-footer-kiri" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Teks Kiri</label>
                    <input id="web-footer-kiri" type="text" name="footer_kiri" value="{{ $getContent('footer_kiri', 'SIPAS – Sistem Informasi Pendaftaran Sidang Sarjana') }}" required class="sipas-input">
                </div>
                <div>
                    <label for="web-footer-kanan" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Teks Kanan</label>
                    <input id="web-footer-kanan" type="text" name="footer_kanan" value="{{ $getContent('footer_kanan', 'Program Studi Sistem Informasi – Universitas Gunadarma') }}" required class="sipas-input">
                </div>
            </div>
        </section>

        <div class="flex items-center justify-between gap-4 pt-1">
            <button type="reset" class="sipas-btn-secondary px-8">Batalkan</button>
            <button type="submit" class="sipas-btn-primary px-9">Simpan</button>
        </div>
    </form>
</div>
@endsection
