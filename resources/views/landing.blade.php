@extends('layouts.guest')

@section('title', 'SIPAS – Sistem Informasi Pendaftaran Sidang Sarjana')

@section('content')
@php
    $contents = $contents ?? collect();
    $getContent = fn (string $key, string $default = ''): string => (string) ($contents->get($key)?->sipas_landing_content_isi ?? $default);
    $getTitle = fn (string $key, string $default = ''): string => (string) ($contents->get($key)?->sipas_landing_content_judul ?? $default);

    $initialQuery = $initialQuery ?? request('q', '');
    $searchResults = $searchResults ?? collect();
    $hasAnyPeriode = $hasAnyPeriode ?? false;
    $activePeriode = $activePeriode ?? null;
    $isPeriodeDitutup = $hasAnyPeriode && $activePeriode === null;
@endphp

<div class="min-h-screen flex flex-col">
    {{-- Hero Section --}}
    <section id="status-pengajuan" class="relative overflow-hidden text-white">
        <img src="{{ asset('images/campus-bg.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover object-center z-0">
        <div class="absolute inset-0 bg-[#4A3B99]/70 z-10"></div>

        {{-- Full-width Top Header --}}
        <header class="relative z-20 w-full px-6 py-5 sm:px-8 sm:py-6 flex items-center justify-between">
            <x-brand-logo />
            @auth
                <div class="flex items-center gap-2.5 text-xs font-semibold">
                    <a href="{{ route(auth()->user()->dashboardRouteName()) }}"
                       class="rounded-full bg-white/15 px-4 py-2 text-white backdrop-blur-xs transition hover:bg-white/25">
                        Dashboard
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="rounded-full bg-white/15 px-4 py-2 text-white backdrop-blur-xs transition hover:bg-white/25 cursor-pointer">
                            Logout
                        </button>
                    </form>
                </div>
            @endauth
        </header>

        <div class="relative z-20 mx-auto max-w-6xl px-5 pt-4 pb-16 sm:px-8 sm:pt-8 sm:pb-24">
            {{-- Hero Center Content --}}
            <div class="mx-auto max-w-3xl text-center">
                <div class="inline-flex items-center rounded-full bg-white/25 px-5 py-1.5 text-xs sm:text-sm font-medium text-white backdrop-blur-xs mb-6">
                    {{ $getContent('label_prodi', 'Program Studi Sistem Informasi — Fakultas Ilmu Komputer dan Teknologi Informasi') }}
                </div>

                <h1 class="mx-auto max-w-[620px] text-3xl sm:text-[44px] font-bold leading-[1.18] tracking-tight text-white mb-5">
                    {!! nl2br(e($getContent('hero_judul', "Selamat Datang di\nSistem Pendaftaran Sidang\nSistem Informasi!"))) !!}
                </h1>

                <p class="mx-auto max-w-[460px] text-sm sm:text-[15px] leading-relaxed text-white/95 mb-8">
                    {{ $getContent('hero_deskripsi', 'Daftar sidang sarjana, unggah berkas persyaratan, dan pantau status pendaftaranmu dalam satu tempat. Masuk dengan email kampus untuk mulai.') }}
                </p>

                {{-- Search Bar --}}
                <form id="landing-search-form" action="{{ route('landing.search') }}" method="GET"
                      class="mx-auto flex max-w-xl items-center gap-2 rounded-2xl bg-white p-1.5 shadow-lg">
                    <div class="flex flex-1 items-center gap-2.5 pl-3">
                        <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                        <input id="landing-search-input"
                               type="text"
                               name="q"
                               value="{{ $initialQuery }}"
                               placeholder="{{ $getContent('search_placeholder', 'Cari Nama atau NPM untuk melihat Riwayat dan Status Pengajuan') }}"
                               class="w-full bg-transparent py-2 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none">
                    </div>
                    <button type="submit" class="sipas-btn-primary rounded-xl px-6 py-2.5 text-xs sm:text-sm shrink-0">
                        Cari
                    </button>
                </form>

                {{-- Live Search Results Table (appears on search, matching Landing Page.png) --}}
                <div id="landing-search-results"
                     class="{{ $initialQuery !== '' ? '' : 'hidden' }} mx-auto mt-6 max-w-xl overflow-hidden rounded-2xl bg-white text-left text-slate-900 shadow-xl">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-[#C7CCF0] text-[11px] font-bold uppercase tracking-wider text-[#3B2E8A]">
                                    <th class="px-5 py-3.5">Nama Mahasiswa</th>
                                    <th class="px-5 py-3.5">NPM</th>
                                    <th class="px-5 py-3.5">Status Pengajuan</th>
                                </tr>
                            </thead>
                            <tbody id="landing-search-tbody" class="divide-y divide-slate-100">
                                @if ($initialQuery !== '')
                                    @forelse ($searchResults as $student)
                                        <tr>
                                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $student['nama'] }}</td>
                                            <td class="px-5 py-3.5 font-semibold text-slate-800">{{ $student['npm'] }}</td>
                                            <td class="px-5 py-3.5"><x-status-badge :status="$student['status']" /></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-5 py-4 text-center text-xs text-slate-500">
                                                Tidak ditemukan data pengajuan untuk "<span class="font-semibold text-slate-700">{{ $initialQuery }}</span>".
                                            </td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Primary CTA --}}
                <div class="mt-8">
                    @auth
                        <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="sipas-btn-gold rounded-full px-8 py-3 text-sm font-bold text-indigo-950">
                            Buka Dashboard
                        </a>
                    @else
                        @if ($isPeriodeDitutup)
                            <span class="sipas-btn-gold rounded-full px-8 py-3 text-sm font-bold text-indigo-950 opacity-60 cursor-not-allowed" aria-disabled="true">
                                {{ $getContent('hero_cta', 'Login untuk mendaftar') }}
                            </span>
                            <p class="mt-3 mx-auto max-w-md rounded-xl bg-white/15 px-4 py-2 text-xs text-white/95 backdrop-blur-xs">
                                {{ $getContent('pesan_periode_ditutup', 'Pendaftaran sidang periode ini telah ditutup. Silakan hubungi admin prodi untuk informasi lebih lanjut.') }}
                            </p>
                        @else
                            <a href="{{ route('login') }}" class="sipas-btn-gold rounded-full px-8 py-3 text-sm font-bold text-indigo-950">
                                {{ $getContent('hero_cta', 'Login untuk mendaftar') }}
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </div>
    </section>

    {{-- Cara Daftar Sidang Section --}}
    <section id="cara-daftar" class="py-16 sm:py-20 px-5 sm:px-8">
        <div class="mx-auto max-w-5xl text-center">
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-950">{{ $getTitle('cara_daftar_header', 'Cara daftar sidang') }}</h2>
            <p class="mt-2 text-sm text-slate-600">{{ $getContent('cara_daftar_header', 'Empat langkah dari akun sampai status pendaftaran.') }}</p>

            {{-- 4-Step Horizontal Stepper --}}
            <div class="relative mt-12">
                {{-- Connector Line (Desktop) --}}
                <div class="hidden md:block absolute top-5 left-[12%] right-[12%] h-[2px] bg-[#3B2E8A]/70"></div>

                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 md:grid-cols-4 relative z-10">
                    @php
                        $steps = [
                            ['num' => 1, 'title' => $getTitle('langkah_1', 'Masuk akun'), 'desc' => $getContent('langkah_1', 'Buat akun dan masuk dengan email kampusmu.'), 'gold' => false],
                            ['num' => 2, 'title' => $getTitle('langkah_2', 'Unggah berkas'), 'desc' => $getContent('langkah_2', 'Isi data diri, lalu unggah KRS aktif, kursus, dan workshop.'), 'gold' => false],
                            ['num' => 3, 'title' => $getTitle('langkah_3', 'Tunggu verifikasi'), 'desc' => $getContent('langkah_3', 'Admin mencocokkan berkasmu dengan data SIA.'), 'gold' => false],
                            ['num' => 4, 'title' => $getTitle('langkah_4', 'Pantau status'), 'desc' => $getContent('langkah_4', 'Cek hasil dan notifikasi. Ada kekurangan? Unggah ulang.'), 'gold' => true],
                        ];
                    @endphp
                    @foreach ($steps as $step)
                        <div class="flex flex-col items-center text-center px-2">
                            <div class="flex h-10 w-10 items-center justify-center rounded-full text-sm font-bold shadow-sm {{ $step['gold'] ? 'bg-[#FFBE0B] text-slate-900' : 'bg-[#3B2E8A] text-white' }}">
                                {{ $step['num'] }}
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">{{ $step['title'] }}</h3>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600 max-w-[200px]">{{ $step['desc'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-10">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRouteName()) }}" class="sipas-btn-primary px-8 py-3 text-sm">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="sipas-btn-primary px-8 py-3 text-sm">
                        {{ $getContent('hero_cta', 'Login untuk mendaftar') }}
                    </a>
                @endauth
            </div>
        </div>
    </section>

    {{-- Paket Materi Ujian Komprehensif Section --}}
    <section class="pb-16 px-5 sm:px-8">
        <div class="mx-auto max-w-6xl rounded-3xl border border-[#DCE0FA] bg-white px-6 py-10 sm:px-10 sm:py-12 shadow-[0_6px_24px_rgba(59,46,138,0.04)]">
            <div class="text-center mb-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-950">{{ $getTitle('paket_header', 'Paket Materi Ujian Komprehensif') }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $getContent('paket_header', 'Mahasiswa sidang Komprehensif memilih satu dari tiga paket materi berikut.') }}</p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($pakets ?? [] as $paket)
                    <div class="rounded-2xl border border-[#C7CCF0] bg-white p-6 transition hover:border-[#3B2E8A]/60 hover:shadow-sm">
                        <h3 class="text-center text-base font-bold text-[#3B2E8A] mb-4">{{ $paket->sipas_paket_nama }}</h3>
                        <ul class="space-y-2 text-xs sm:text-[13px] text-slate-700 list-disc pl-4">
                            @foreach ($paket->sipas_paket_materi ?? [] as $subject)
                                <li>{{ $subject }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Footer --}}
    <footer class="mt-auto border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-5 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8">
            <span>{{ $getContent('footer_kiri', 'SIPAS – Sistem Informasi Pendaftaran Sidang Sarjana') }}</span>
            <span>{{ $getContent('footer_kanan', 'Program Studi Sistem Informasi – Universitas Gunadarma') }}</span>
        </div>
    </footer>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchUrl = @json(route('landing.search'));
    const form = document.getElementById('landing-search-form');
    const input = document.getElementById('landing-search-input');
    const resultsBox = document.getElementById('landing-search-results');
    const tbody = document.getElementById('landing-search-tbody');

    const badgeMap = {
        'Menunggu': 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]',
        'Diproses': 'bg-[#DBEAFE] text-[#1D4ED8] border-[#BFDBFE]',
        'Perlu Perbaikan': 'bg-[#FEE2E2] text-[#DC2626] border-[#FECACA]',
        'Selesai': 'bg-[#DCFCE7] text-[#15803D] border-[#BBF7D0]',
    };

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const renderResults = async (query) => {
        const q = query.trim();
        if (!q) {
            resultsBox.classList.add('hidden');
            return;
        }

        try {
            const response = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const payload = await response.json();
            const filtered = Array.isArray(payload.data) ? payload.data : [];

            resultsBox.classList.remove('hidden');

            if (filtered.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="3" class="px-5 py-4 text-center text-xs text-slate-500">
                            Tidak ditemukan data pengajuan untuk "<span class="font-semibold text-slate-700">${escapeHtml(q)}</span>".
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = filtered.map((s) => `
                <tr>
                    <td class="px-5 py-3.5 font-semibold text-slate-900">${escapeHtml(s.nama)}</td>
                    <td class="px-5 py-3.5 font-semibold text-slate-800">${escapeHtml(s.npm)}</td>
                    <td class="px-5 py-3.5">
                        <span class="inline-flex items-center justify-center rounded-full border px-3 py-0.5 text-xs font-semibold ${badgeMap[s.status] || 'bg-slate-100 text-slate-700 border-slate-200'}">
                            ${escapeHtml(s.status)}
                        </span>
                    </td>
                </tr>
            `).join('');
        } catch (err) {
            form?.submit();
        }
    };

    form?.addEventListener('submit', (e) => {
        e.preventDefault();
        renderResults(input.value || '');
    });

    input?.addEventListener('input', () => {
        if (input.value.trim() === '') {
            resultsBox.classList.add('hidden');
        }
    });
});
</script>
@endpush
