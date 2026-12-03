@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'riwayat',
])

@section('title', 'Detail Pengajuan – SIPAS')
@section('page_title', 'Riwayat Pengajuan')

@section('content')
@php
    $mahasiswa = $pendaftaran->mahasiswa;
    $mhsUser = $mahasiswa?->user;
    $paketSnapshot = $pendaftaran->sipas_pendaftaran_paket_snapshot;
    $formatBytes = function (?int $bytes): string {
        $bytes = (int) $bytes;
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return number_format($bytes / (1024 * 1024), 2).' MB';
    };
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ route('mahasiswa.riwayat') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#3B2E8A] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Pengajuan
        </a>
        <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">{{ $pendaftaran->kode_pengajuan }}</h2>
        <p class="mt-1 text-sm text-slate-600">Diajukan {{ $pendaftaran->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</p>
    </div>

    @error('berkas')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm font-medium text-red-700">
            {{ $message }}
        </div>
    @enderror

    {{-- Informasi Pendaftaran --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-5">Informasi Pendaftaran</h3>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <div class="text-xs font-medium text-slate-400">Nama</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $mhsUser?->sipas_user_nama ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">NPM</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Angkatan</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}</div>
            </div>

            <div>
                <div class="text-xs font-medium text-slate-400">Jalur Pendaftaran</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_jalur }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Jenis Sidang</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_kategori_sidang }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Dosen Pembimbing</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_dosen_pembimbing ?? '-' }}</div>
            </div>

            <div>
                <div class="text-xs font-medium text-slate-400">Judul Skripsi</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_judul ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Pembimbing Penulisan Ilmiah</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_dosen_pi ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Paket Komprehensif</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">
                    @if ($paketSnapshot)
                        {{ $paketSnapshot['nama'] ?? '-' }}
                        @if (! empty($paketSnapshot['materi']))
                            <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ implode(', ', $paketSnapshot['materi']) }}</span>
                        @endif
                    @else
                        -
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Catatan Pemeriksaan (Jika Ada) --}}
    @if ($pendaftaran->catatan->isNotEmpty())
        <section class="sipas-card p-6 sm:p-7">
            <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Catatan Pemeriksaan</h3>
            <div class="space-y-3">
                @foreach ($pendaftaran->catatan as $catatan)
                    <div class="rounded-xl border border-[#C7CCF0] bg-[#F9FAFF] px-4 py-3 text-xs sm:text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-[#3B2E8A]">{{ $catatan->sipas_catatan_kategori }}</span>
                            <span class="text-xs text-slate-500">{{ $catatan->sipas_catatan_tanggal?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</span>
                        </div>
                        @if ($catatan->sipas_catatan_isi)
                            <p class="mt-1 text-slate-700">{{ $catatan->sipas_catatan_isi }}</p>
                        @endif
                        @if ($catatan->sipas_catatan_tindak_lanjut)
                            <p class="mt-1 text-slate-600"><span class="font-semibold">Tindak Lanjut:</span> {{ $catatan->sipas_catatan_tindak_lanjut }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Status Pengajuan --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Status Pengajuan</h3>
        <ol class="relative border-l-2 border-slate-200 ml-2 space-y-4">
            @foreach ($pendaftaran->riwayatStatus as $riwayat)
                <li class="pl-5 relative">
                    <span class="absolute -left-[7px] top-1.5 h-3 w-3 rounded-full bg-[#3B2E8A] ring-4 ring-white"></span>
                    <div class="text-sm font-bold text-slate-900">{{ $riwayat->statusBaru?->sipas_status_nama ?? '-' }}</div>
                    <div class="mt-0.5 text-xs text-slate-400">{{ $riwayat->sipas_riwayat_waktu?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB – {{ $riwayat->user?->sipas_user_nama ?? '-' }}</div>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Dokumen Persyaratan & Hasil Pemeriksaan --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Dokumen Persyaratan & Hasil Pemeriksaan</h3>

        <div class="space-y-3">
            @foreach ($latestDocuments as $doc)
                <div class="rounded-xl border border-[#C7CCF0] px-4 py-3.5 space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="text-xs text-slate-500">{{ $doc->sipas_berkas_jenis }}</div>
                            <div class="mt-0.5 text-sm font-semibold text-slate-900">
                                {{ $doc->sipas_berkas_nama_file }} – {{ $formatBytes($doc->sipas_berkas_ukuran) }} – diunggah {{ $doc->sipas_berkas_tanggal_upload?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB
                            </div>
                            @if ($doc->sipas_berkas_catatan)
                                <div class="mt-1 text-xs text-red-600">Catatan: {{ $doc->sipas_berkas_catatan }}</div>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 self-start sm:self-center">
                            <x-status-badge :status="$doc->sipas_berkas_hasil" />
                            <a href="{{ route('berkas.download', $doc) }}" class="text-xs sm:text-sm font-semibold text-[#3B2E8A] hover:underline">
                                Unduh
                            </a>
                        </div>
                    </div>

                    @if ($doc->sipas_berkas_hasil === \App\Models\Berkas::HASIL_TIDAK_LENGKAP)
                        <form action="{{ route('mahasiswa.berkas.reupload', [$pendaftaran, $doc]) }}"
                              method="POST"
                              enctype="multipart/form-data"
                              class="flex flex-col gap-2.5 sm:flex-row sm:items-center border-t border-slate-100 pt-3">
                            @csrf
                            <input type="file"
                                   name="berkas"
                                   accept="application/pdf,.pdf"
                                   required
                                   class="flex-1 text-xs text-slate-700 file:mr-3 file:rounded-full file:border file:border-[#C7CCF0] file:bg-[#F4F5FC] file:px-4 file:py-1.5 file:text-xs file:font-semibold file:text-[#3B2E8A] hover:file:bg-[#E7EAFA]">
                            <button type="submit" class="sipas-btn-primary px-5 py-1.5 text-xs shrink-0">
                                Unggah Ulang PDF
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Riwayat Pembaruan Berkas --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Riwayat Pembaruan Berkas</h3>

        <div class="space-y-3">
            @foreach ($documentHistory as $doc)
                <div class="rounded-xl border border-[#C7CCF0] px-4 py-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm font-semibold text-slate-900">{{ $doc->sipas_berkas_jenis }} — versi {{ $doc->sipas_berkas_versi }}</div>
                    <div class="text-xs text-slate-500">{{ $doc->sipas_berkas_tanggal_upload?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB oleh {{ $mhsUser?->sipas_user_nama ?? '-' }}</div>
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
