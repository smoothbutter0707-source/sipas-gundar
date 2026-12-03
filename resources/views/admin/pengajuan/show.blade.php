@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'pengajuan',
])

@section('title', 'Periksa Pengajuan – SIPAS')
@section('page_title', 'Daftar Pengajuan')

@section('content')
@php
    $role = $role ?? 'admin';
    $backRoute = $role === 'super-admin' ? route('super-admin.pengajuan.index') : route('admin.pengajuan.index');
    $mahasiswa = $pendaftaran->mahasiswa;
    $mhsUser = $mahasiswa?->user;
    $currentStatus = $pendaftaran->status?->sipas_status_nama ?? 'Menunggu';
    $paketSnapshot = $pendaftaran->sipas_pendaftaran_paket_snapshot;
    $latestCatatan = $pendaftaran->catatan->firstWhere('sipas_catatan_tampil_ke_mahasiswa', true);
    $selectedKategoris = old('kategori_hasil', [$latestCatatan?->sipas_catatan_kategori ?? 'Persyaratan terpenuhi']);
    if (! is_array($selectedKategoris)) {
        $selectedKategoris = [$selectedKategoris];
    }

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
    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <a href="{{ $backRoute }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#3B2E8A] transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Kembali ke Daftar Pengajuan
            </a>
            <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">{{ $pendaftaran->kode_pengajuan }} — {{ $mhsUser?->sipas_user_nama ?? '-' }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }} – Angkatan {{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }} – diajukan {{ $pendaftaran->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</p>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <x-status-badge :status="$currentStatus" class="px-4 py-1.5 text-sm" />
            @if ($currentStatus === \App\Models\Status::MENUNGGU)
                <form action="{{ route('admin.pengajuan.start-review', $pendaftaran) }}" method="POST">
                    @csrf
                    <button type="submit" class="sipas-btn-primary px-6 py-2 text-xs sm:text-sm">
                        Mulai Periksa
                    </button>
                </form>
            @endif
        </div>
    </div>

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
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $paketSnapshot['nama'] ?? '-' }}</div>
            </div>

            <div class="sm:col-span-3">
                <div class="text-xs font-medium text-slate-400">Pembaruan Berkas Terakhir</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $pendaftaran->sipas_pendaftaran_diubah_pada?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</div>
            </div>
        </div>
    </section>

    {{-- Pemeriksaan Dokumen & Persyaratan Akademik --}}
    <form id="pemeriksaan-form" action="{{ route('admin.pengajuan.pemeriksaan.store', $pendaftaran) }}" method="POST" class="sipas-card p-6 sm:p-7 space-y-5">
        @csrf
        <h3 class="text-base font-bold text-[#3B2E8A]">Pemeriksaan Dokumen & Persyaratan Akademik</h3>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Document Inspection List --}}
        <div class="space-y-3">
            @foreach ($latestDocuments as $doc)
                <div class="rounded-xl border border-[#C7CCF0] px-4 py-3.5 space-y-2.5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="text-xs text-slate-500">{{ $doc->sipas_berkas_jenis }} (versi {{ $doc->sipas_berkas_versi }})</div>
                            <div class="mt-0.5 text-sm font-semibold text-slate-900">
                                {{ $doc->sipas_berkas_nama_file }} – {{ $formatBytes($doc->sipas_berkas_ukuran) }} – diunggah {{ $doc->sipas_berkas_tanggal_upload?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB
                            </div>
                        </div>

                        <div class="flex items-center gap-3 self-start sm:self-center">
                            <select name="berkas_hasil[{{ $doc->sipas_berkas_id }}]"
                                    aria-label="Status {{ $doc->sipas_berkas_jenis }}"
                                    class="rounded-lg border border-[#C7CCF0] bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 focus:border-[#3B2E8A] focus:outline-none">
                                <option value="Belum Diperiksa" {{ $doc->sipas_berkas_hasil === \App\Models\Berkas::HASIL_BELUM_DIPERIKSA ? 'selected' : '' }}>Belum Diperiksa</option>
                                <option value="Lengkap" {{ $doc->sipas_berkas_hasil === \App\Models\Berkas::HASIL_LENGKAP ? 'selected' : '' }}>Lengkap</option>
                                <option value="Tidak Lengkap" {{ $doc->sipas_berkas_hasil === \App\Models\Berkas::HASIL_TIDAK_LENGKAP ? 'selected' : '' }}>Tidak Lengkap</option>
                            </select>
                            <a href="{{ route('berkas.download', $doc) }}" class="text-xs sm:text-sm font-semibold text-[#3B2E8A] hover:underline">
                                Unduh
                            </a>
                        </div>
                    </div>
                    <div>
                        <input type="text"
                               name="berkas_catatan[{{ $doc->sipas_berkas_id }}]"
                               value="{{ old("berkas_catatan.{$doc->sipas_berkas_id}", $doc->sipas_berkas_catatan) }}"
                               placeholder="Catatan berkas (opsional jika Tidak Lengkap)"
                               class="sipas-input py-1.5 text-xs">
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Academic Check & Category Grid --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="rounded-2xl border border-[#C7CCF0] p-5 lg:col-span-7 space-y-4">
                <div class="text-sm font-bold text-[#3B2E8A]">Pemeriksaan Persyaratan Akademik (manual berdasarkan SIA)</div>

                <div>
                    <label for="hasil-akademik" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Hasil pemeriksaan akademik</label>
                    <select id="hasil-akademik" name="hasil_akademik" class="sipas-select max-w-xs">
                        <option value="terpenuhi" {{ old('hasil_akademik', 'terpenuhi') === 'terpenuhi' ? 'selected' : '' }}>Terpenuhi</option>
                        <option value="belum_terpenuhi" {{ old('hasil_akademik') === 'belum_terpenuhi' ? 'selected' : '' }}>Belum Terpenuhi</option>
                    </select>
                </div>

                <div>
                    <label for="catatan-akademik" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Catatan akademik</label>
                    <input id="catatan-akademik" type="text" name="catatan_akademik" value="{{ old('catatan_akademik') }}" placeholder="Contoh: IPK dan nilai mata kuliah sesuai SIA" class="sipas-input">
                </div>
            </div>

            <div class="rounded-2xl border border-[#C7CCF0] p-5 lg:col-span-5">
                <div class="text-sm font-bold text-[#3B2E8A] mb-3.5">Kategori Hasil Pemeriksaan</div>
                <div class="space-y-2.5 text-sm text-slate-800">
                    @foreach ([
                        'Persyaratan terpenuhi' => 'Terpenuhi',
                        'Kendala berkas' => 'Kendala Berkas',
                        'Kendala cicilan' => 'Cicilan',
                        'Kendala nilai' => 'Kendala Nilai',
                    ] as $label => $canonical)
                        @php
                            $checked = in_array($label, $selectedKategoris, true) || in_array($canonical, $selectedKategoris, true);
                        @endphp
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox"
                                   name="kategori_hasil[]"
                                   value="{{ $label }}"
                                   {{ $checked ? 'checked' : '' }}
                                   data-kategori-checkbox
                                   class="h-4 w-4 rounded border-[#FFBE0B] text-[#FFBE0B] accent-[#FFBE0B] focus:ring-[#FFBE0B]">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Notes & Action --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="catatan-pemeriksaan" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Catatan pemeriksaan</label>
                <input id="catatan-pemeriksaan" type="text" name="catatan_pemeriksaan" value="{{ old('catatan_pemeriksaan', $latestCatatan?->sipas_catatan_isi) }}" placeholder="Wajib diisi jika terdapat kendala" class="sipas-input @error('catatan_pemeriksaan') border-red-400 @enderror">
                @error('catatan_pemeriksaan')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="tindak-lanjut" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Tindak lanjut</label>
                <input id="tindak-lanjut" type="text" name="tindak_lanjut" value="{{ old('tindak_lanjut', $latestCatatan?->sipas_catatan_tindak_lanjut) }}" placeholder="Tindak lanjut yang diharapkan" class="sipas-input">
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="sipas-btn-primary px-7">
                Simpan Hasil Pemeriksaan
            </button>
        </div>
    </form>

    {{-- Bottom History Cards --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <section class="sipas-card p-6 lg:col-span-5">
            <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Riwayat Status</h3>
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

        <section class="sipas-card p-6 lg:col-span-7">
            <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Riwayat Pembaruan Berkas</h3>
            <div class="space-y-2.5">
                @foreach ($documentHistory as $doc)
                    <div class="rounded-xl border border-[#C7CCF0] px-4 py-2.5 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-xs sm:text-sm font-semibold text-slate-900">{{ $doc->sipas_berkas_jenis }} — versi {{ $doc->sipas_berkas_versi }}</span>
                        <span class="text-[11px] sm:text-xs text-slate-500">{{ $doc->sipas_berkas_tanggal_upload?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB · {{ $mhsUser?->sipas_user_nama ?? '-' }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const checkboxes = Array.from(document.querySelectorAll('[data-kategori-checkbox]'));
    checkboxes.forEach((cb) => {
        cb.addEventListener('change', () => {
            if (!cb.checked) return;
            if (cb.value === 'Persyaratan terpenuhi') {
                checkboxes.forEach((other) => {
                    if (other !== cb) other.checked = false;
                });
            } else {
                checkboxes.forEach((other) => {
                    if (other.value === 'Persyaratan terpenuhi') other.checked = false;
                });
            }
        });
    });
});
</script>
@endpush
