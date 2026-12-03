@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'dashboard',
])

@section('title', 'Dashboard Monitoring – SIPAS')
@section('page_title', 'Dashboard')

@section('content')
@php
    $role = $role ?? 'admin';
    $detailRoute = $role === 'super-admin' ? 'super-admin.pengajuan.show' : 'admin.pengajuan.show';
    $totalPengajuan = $totalPengajuan ?? 0;
    $totalMahasiswa = $totalMahasiswa ?? 0;
    $totalSelesai = $totalSelesai ?? 0;
    $totalDiproses = $totalDiproses ?? 0;
    $angkatanData = $angkatanData ?? [];
    $maxBarValue = $maxBarValue ?? 4;
    $donutCounts = $donutCounts ?? ['Kendala Berkas' => 0, 'Kendala Cicilan' => 0, 'Kendala Nilai' => 0, 'Persyaratan Terpenuhi' => 0];
    $recentSubmissions = $recentSubmissions ?? collect();

    $circumference = 263.89;
    $donutTotal = array_sum($donutCounts);
    $kbLen = $donutTotal > 0 ? round(($donutCounts['Kendala Berkas'] / $donutTotal) * $circumference, 2) : 0;
    $kcLen = $donutTotal > 0 ? round(($donutCounts['Kendala Cicilan'] / $donutTotal) * $circumference, 2) : 0;
    $knLen = $donutTotal > 0 ? round(($donutCounts['Kendala Nilai'] / $donutTotal) * $circumference, 2) : 0;
    $ptLen = $donutTotal > 0 ? round(($donutCounts['Persyaratan Terpenuhi'] / $donutTotal) * $circumference, 2) : 0;
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Dashboard Monitoring</h2>
        <p class="mt-1 text-sm text-slate-600">Ringkasan pengajuan sidang berdasarkan data database.</p>
    </div>

    {{-- 4 Stat KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="sipas-card px-5 py-4 flex items-center gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EEF0FD] text-[#3B2E8A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900">{{ $totalPengajuan }}</div>
                <div class="text-xs text-slate-500">Jumlah Pengajuan</div>
            </div>
        </div>

        <div class="sipas-card px-5 py-4 flex items-center gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EEF0FD] text-[#3B2E8A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900">{{ $totalMahasiswa }}</div>
                <div class="text-xs text-slate-500">Total Mahasiswa</div>
            </div>
        </div>

        <div class="sipas-card px-5 py-4 flex items-center gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EEF0FD] text-[#3B2E8A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900">{{ $totalSelesai }}</div>
                <div class="text-xs text-slate-500">Memenuhi Persyaratan</div>
            </div>
        </div>

        <div class="sipas-card px-5 py-4 flex items-center gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#EEF0FD] text-[#3B2E8A]">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 0 0 4.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 0 1-15.357-2m15.357 2H15"/>
                </svg>
            </div>
            <div>
                <div class="text-xl font-bold text-slate-900">{{ $totalDiproses }}</div>
                <div class="text-xs text-slate-500">Sedang Diproses</div>
            </div>
        </div>
    </div>

    {{-- Charts Row --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Grouped Bar Chart --}}
        <section class="sipas-card p-6 lg:col-span-7">
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-5">Target Peserta & Pengajuan per Angkatan</h3>

            <div class="flex gap-3 items-end h-52 pt-4">
                {{-- Y Axis Labels --}}
                <div class="flex flex-col justify-between h-full pb-6 text-[11px] font-medium text-slate-400 select-none">
                    <span>{{ $maxBarValue }}</span>
                    <span>{{ (int) round($maxBarValue * 0.75) }}</span>
                    <span>{{ (int) round($maxBarValue * 0.5) }}</span>
                    <span>{{ (int) round($maxBarValue * 0.25) }}</span>
                    <span>0</span>
                </div>

                {{-- Bars Area --}}
                <div class="flex-1 flex flex-col h-full">
                    <div class="flex-1 border-l border-b border-slate-300 grid gap-4 sm:gap-8 px-4 sm:px-8 items-end" style="grid-template-columns: repeat({{ max(1, count($angkatanData)) }}, minmax(0, 1fr));">
                        @forelse ($angkatanData as $item)
                            <div class="flex items-end justify-center gap-2 h-full pt-2">
                                <div class="w-8 sm:w-12 rounded-t-xl bg-[#9D9EF2] transition-all hover:opacity-90"
                                     style="height: {{ $item['mPct'] }}%"
                                     title="Mahasiswa {{ $item['angkatan'] }}: {{ $item['mahasiswa'] }}"></div>
                                <div class="w-8 sm:w-12 rounded-t-xl bg-[#3B2E8A] transition-all hover:opacity-90"
                                     style="height: {{ $item['pPct'] }}%"
                                     title="Pengajuan {{ $item['angkatan'] }}: {{ $item['pengajuan'] }}"></div>
                            </div>
                        @empty
                            <div class="flex items-center justify-center h-full text-xs text-slate-400">Belum ada data angkatan</div>
                        @endforelse
                    </div>
                    <div class="grid gap-4 sm:gap-8 px-4 sm:px-8 pt-2 text-center text-xs text-slate-500" style="grid-template-columns: repeat({{ max(1, count($angkatanData)) }}, minmax(0, 1fr));">
                        @foreach ($angkatanData as $item)
                            <span>{{ $item['angkatan'] }}</span>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-center gap-5 text-xs font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#9D9EF2]"></span> Target Mahasiswa
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#3B2E8A]"></span> Pengajuan Masuk
                </span>
            </div>
        </section>

        {{-- Donut Chart --}}
        <section class="sipas-card p-6 lg:col-span-5 flex flex-col justify-between">
            <h3 class="text-sm sm:text-base font-bold text-slate-900">Pengajuan Per Kategori Kendala</h3>

            <div class="my-4 flex justify-center">
                <svg viewBox="0 0 120 120" class="h-40 w-40 -rotate-90">
                    <circle cx="60" cy="60" r="42" fill="none" stroke="#EEF0FD" stroke-width="18"/>
                    @if ($kbLen > 0)
                        <circle cx="60" cy="60" r="42" fill="none" stroke="#DC2626" stroke-width="18"
                                stroke-dasharray="{{ $kbLen }} {{ $circumference }}" stroke-dashoffset="0"/>
                    @endif
                    @if ($kcLen > 0)
                        <circle cx="60" cy="60" r="42" fill="none" stroke="#F59E0B" stroke-width="18"
                                stroke-dasharray="{{ $kcLen }} {{ $circumference }}" stroke-dashoffset="-{{ $kbLen }}"/>
                    @endif
                    @if ($knLen > 0)
                        <circle cx="60" cy="60" r="42" fill="none" stroke="#45339E" stroke-width="18"
                                stroke-dasharray="{{ $knLen }} {{ $circumference }}" stroke-dashoffset="-{{ $kbLen + $kcLen }}"/>
                    @endif
                    @if ($ptLen > 0)
                        <circle cx="60" cy="60" r="42" fill="none" stroke="#9D9EF2" stroke-width="18"
                                stroke-dasharray="{{ $ptLen }} {{ $circumference }}" stroke-dashoffset="-{{ $kbLen + $kcLen + $knLen }}"/>
                    @endif
                </svg>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-semibold text-slate-800">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#DC2626]"></span> Kendala Berkas ({{ $donutCounts['Kendala Berkas'] }})
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#F59E0B]"></span> Kendala Cicilan ({{ $donutCounts['Kendala Cicilan'] }})
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#45339E]"></span> Kendala Nilai ({{ $donutCounts['Kendala Nilai'] }})
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-xs bg-[#9D9EF2]"></span> Persyaratan Terpenuhi ({{ $donutCounts['Persyaratan Terpenuhi'] }})
                </span>
            </div>
        </section>
    </div>

    {{-- Bottom Row --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Ringkasan per Angkatan --}}
        <section class="sipas-card p-6 lg:col-span-6">
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-4">Ringkasan per Angkatan</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-slate-300 text-slate-700 font-semibold">
                            <th class="py-2.5 pr-4">Angkatan</th>
                            <th class="py-2.5 px-4">Mahasiswa</th>
                            <th class="py-2.5 pl-4">Pengajuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 text-slate-800">
                        @forelse ($angkatanData as $item)
                            <tr>
                                <td class="py-2.5 pr-4 font-medium">{{ $item['angkatan'] }}</td>
                                <td class="py-2.5 px-4">{{ $item['mahasiswa'] }}</td>
                                <td class="py-2.5 pl-4">{{ $item['pengajuan'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-xs text-slate-500">Belum ada data ringkasan per angkatan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Pengajuan Terbaru --}}
        <section class="sipas-card p-6 lg:col-span-6">
            <h3 class="text-sm sm:text-base font-bold text-slate-900 mb-4">Pengajuan Terbaru</h3>

            <div class="space-y-2.5">
                @forelse ($recentSubmissions as $sub)
                    <a href="{{ route($detailRoute, $sub) }}"
                       class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#C7CCF0] px-4 py-2.5 transition hover:bg-[#F7F8FD]">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="text-xs sm:text-sm font-semibold text-slate-900">{{ $sub->mahasiswa?->user?->sipas_user_nama ?? '-' }}</span>
                            <span class="text-[11px] text-slate-500 truncate">{{ $sub->mahasiswa?->sipas_mahasiswa_npm ?? '-' }} • {{ $sub->sipas_pendaftaran_kategori_sidang }} • {{ $sub->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y') }}</span>
                        </div>
                        <x-status-badge :status="$sub->status?->sipas_status_nama ?? 'Menunggu'" />
                    </a>
                @empty
                    <p class="text-xs text-slate-500">Belum ada pengajuan masuk.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
