@extends('layouts.app', [
    'role' => $role ?? 'admin',
    'activeMenu' => 'registrasi',
])

@section('title', 'Detail Registrasi – SIPAS')
@section('page_title', 'Daftar Registrasi')

@section('content')
@php
    $mahasiswa = $registrant->mahasiswa;
    $status = $registrant->sipas_user_status_verifikasi;
    $badgeStatus = $status === \App\Models\User::STATUS_MENUNGGU ? 'Menunggu' : $status;
    $selectedTindakan = old('tindakan', $status === \App\Models\User::STATUS_DITOLAK ? 'tolak' : 'setujui');
    $defaultCatatan = old('catatan_otomatis', $registrant->sipas_user_catatan_verifikasi ?: 'Nama sesuai, NPM sesuai, Angkatan sesuai, Status Mahasiswa aktif');
@endphp

<div class="space-y-6">
    <div>
        <a href="{{ route('admin.registrasi.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-[#3B2E8A] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Daftar Registrasi
        </a>
        <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">{{ $registrant->kode_registrasi }} — {{ $registrant->sipas_user_nama }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }} – Angkatan {{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }} – didaftarkan {{ $registrant->created_at?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</p>
    </div>

    {{-- Data Registrasi --}}
    <section class="sipas-card p-6 sm:p-7">
        <h3 class="text-base font-bold text-[#3B2E8A] mb-5">Data Registrasi</h3>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <div class="text-xs font-medium text-slate-400">Nama</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $registrant->sipas_user_nama }}</div>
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
                <div class="text-xs font-medium text-slate-400">Email Pribadi</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $registrant->sipas_user_email }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Tanggal Daftar</div>
                <div class="mt-1 text-sm font-semibold text-slate-900">{{ $registrant->created_at?->translatedFormat('d F Y') ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-400">Status</div>
                <div class="mt-1"><x-status-badge :status="$badgeStatus" :outline="$badgeStatus === 'Ditolak' || $badgeStatus === 'Aktif'" /></div>
            </div>
        </div>
    </section>

    <form id="verifikasi-registrasi-form" action="{{ route('admin.registrasi.verify', $registrant) }}" method="POST" class="space-y-6">
        @csrf
        {{-- Pencocokan Data SIA --}}
        <section class="sipas-card p-6 sm:p-7 space-y-4">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A]">Pencocokan Data SIA</h3>
                <p class="mt-1 text-xs sm:text-sm text-slate-600">Buka SIA, cari NPM mahasiswa, dan tentukan hasilnya.</p>
            </div>

            <div class="space-y-4">
                {{-- Row 1: Nama lengkap --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                    <div class="sm:col-span-8">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Nama lengkap</label>
                        <input type="text" value="{{ $registrant->sipas_user_nama }}" readonly class="sipas-input bg-slate-50/70">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Hasil</label>
                        <select data-sia-field="Nama" class="sia-match-select sipas-select">
                            <option value="sesuai" selected>Sesuai</option>
                            <option value="tidak sesuai">Tidak Sesuai</option>
                        </select>
                    </div>
                </div>

                {{-- Row 2: NPM --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                    <div class="sm:col-span-8">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">NPM</label>
                        <input type="text" value="{{ $mahasiswa?->sipas_mahasiswa_npm ?? '-' }}" readonly class="sipas-input bg-slate-50/70">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Hasil</label>
                        <select data-sia-field="NPM" class="sia-match-select sipas-select">
                            <option value="sesuai" selected>Sesuai</option>
                            <option value="tidak sesuai">Tidak Sesuai</option>
                        </select>
                    </div>
                </div>

                {{-- Row 3: Angkatan --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                    <div class="sm:col-span-8">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Angkatan</label>
                        <input type="text" value="{{ $mahasiswa?->sipas_mahasiswa_angkatan ?? '-' }}" readonly class="sipas-input bg-slate-50/70">
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Hasil</label>
                        <select data-sia-field="Angkatan" class="sia-match-select sipas-select">
                            <option value="sesuai" selected>Sesuai</option>
                            <option value="tidak sesuai">Tidak Sesuai</option>
                        </select>
                    </div>
                </div>

                {{-- Row 4: Status Mahasiswa --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                    <div class="sm:col-span-8">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Status Mahasiswa</label>
                        <select id="sia-status-mhs" class="sipas-select max-w-xs">
                            <option value="aktif" selected>Aktif</option>
                            <option value="cuti">Cuti</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="sm:col-span-4">
                        <label class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Hasil</label>
                        <select data-sia-field="Status Mahasiswa" class="sia-match-select sipas-select">
                            <option value="sesuai" selected>Sesuai</option>
                            <option value="tidak sesuai">Tidak Sesuai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="catatan-otomatis" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Catatan Otomatis</label>
                    <input id="catatan-otomatis" type="text" name="catatan_otomatis" value="{{ $defaultCatatan }}" readonly class="sipas-input bg-slate-50/70 text-slate-700">
                    @error('catatan_otomatis')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        {{-- Tindakan --}}
        <section class="sipas-card p-6 sm:p-7">
            <h3 class="text-base font-bold text-[#3B2E8A] mb-4">Tindakan</h3>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <label class="tindakan-card cursor-pointer rounded-2xl bg-white p-5 flex items-center gap-4 transition {{ $selectedTindakan === 'setujui' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }}">
                    <input type="radio" name="tindakan" value="setujui" class="sr-only" {{ $selectedTindakan === 'setujui' ? 'checked' : '' }}>
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                        <span class="custom-radio-dot {{ $selectedTindakan === 'setujui' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                    </span>
                    <div class="flex-1 text-center pr-4">
                        <div class="text-sm font-bold text-[#3B2E8A]">Setujui Registrasi</div>
                        <div class="mt-0.5 text-xs text-slate-500">Status akun menjadi Aktif. Mahasiswa dapat mulai mendaftar sidang.</div>
                    </div>
                </label>

                <label class="tindakan-card cursor-pointer rounded-2xl bg-white p-5 flex items-center gap-4 transition {{ $selectedTindakan === 'tolak' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }}">
                    <input type="radio" name="tindakan" value="tolak" class="sr-only" {{ $selectedTindakan === 'tolak' ? 'checked' : '' }}>
                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                        <span class="custom-radio-dot {{ $selectedTindakan === 'tolak' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                    </span>
                    <div class="flex-1 text-center pr-4">
                        <div class="text-sm font-bold text-[#3B2E8A]">Tolak Registrasi</div>
                        <div class="mt-0.5 text-xs text-slate-500">Status akun menjadi Ditolak. Alasan penolakan otomatis ditampilkan.</div>
                    </div>
                </label>
            </div>
            @error('tindakan')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </section>

        <div class="flex items-center justify-center gap-4 pt-1">
            <a href="{{ route('admin.registrasi.index') }}" class="sipas-btn-secondary px-8">Batal</a>
            <button type="submit" class="sipas-btn-primary px-8">Simpan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const updateCatatan = () => {
        const parts = [];
        document.querySelectorAll('.sia-match-select').forEach((sel) => {
            const field = sel.dataset.siaField;
            if (field === 'Status Mahasiswa') {
                const st = document.getElementById('sia-status-mhs')?.value || 'aktif';
                parts.push(`Status Mahasiswa ${st}`);
            } else {
                parts.push(`${field} ${sel.value}`);
            }
        });
        document.getElementById('catatan-otomatis').value = parts.join(', ');
    };

    document.querySelectorAll('.sia-match-select, #sia-status-mhs').forEach((el) => {
        el.addEventListener('change', updateCatatan);
    });

    document.querySelectorAll('input[name="tindakan"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('input[name="tindakan"]').forEach((r) => {
                const card = r.closest('.tindakan-card');
                const dot = card.querySelector('.custom-radio-dot');
                if (r.checked) {
                    card.classList.remove('border', 'border-[#C7CCF0]');
                    card.classList.add('border-2', 'border-[#FFBE0B]');
                    dot.classList.remove('hidden');
                } else {
                    card.classList.remove('border-2', 'border-[#FFBE0B]');
                    card.classList.add('border', 'border-[#C7CCF0]');
                    dot.classList.add('hidden');
                }
            });
        });
    });
});
</script>
@endpush
