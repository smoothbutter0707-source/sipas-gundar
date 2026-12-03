@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'pengajuan',
])

@section('title', 'Formulir Pendaftaran Sidang – SIPAS')
@section('page_title', 'Pengajuan Sidang')

@section('content')
@php
    $user = $user ?? auth()->user();
    $mahasiswa = $mahasiswa ?? $user?->mahasiswa;
    $pakets = $pakets ?? collect();
    $selectedJalur = old('jalur', 'reguler');
    $selectedJenis = old('jenis_sidang', 'skripsi');
    $selectedPaketId = old('paket_id', $pakets->first()?->sipas_paket_id);
@endphp

<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Formulir Pendaftaran Sidang</h2>
        <p class="mt-1 text-sm text-slate-600">Lengkapi setiap langkah, lalu kirim pengajuan Anda.</p>
    </div>

    {{-- 5-Step Progress Indicator --}}
    <nav aria-label="Langkah Pendaftaran" class="overflow-x-auto pb-2">
        <ol id="wizard-stepper" class="flex min-w-[600px] items-center justify-between gap-2">
            @foreach ([
                1 => 'Identitas',
                2 => 'Jalur & Jenis',
                3 => 'Detail Sidang',
                4 => 'Unggah Berkas',
                5 => 'Konfirmasi',
            ] as $stepNum => $stepLabel)
                <li class="flex items-center gap-2.5" data-step-indicator="{{ $stepNum }}">
                    <span data-step-circle
                          class="flex h-8 w-8 items-center justify-center rounded-full border text-xs font-bold transition {{ $stepNum === 1 ? 'border-[#3B2E8A] bg-[#3B2E8A] text-white' : 'border-[#C7CCF0] bg-white text-[#3B2E8A]' }}">
                        {{ $stepNum }}
                    </span>
                    <span data-step-text
                          class="text-xs sm:text-sm font-semibold transition {{ $stepNum === 1 ? 'text-[#3B2E8A]' : 'text-slate-500' }}">
                        {{ $stepLabel }}
                    </span>
                </li>
            @endforeach
        </ol>
    </nav>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700 space-y-1">
            <div class="font-bold">Mohon periksa kembali data pengajuan Anda:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Multi-step Form Container --}}
    <form id="sipas-submission-form" action="{{ route('mahasiswa.pengajuan.store') }}" method="POST" enctype="multipart/form-data" class="sipas-card p-6 sm:p-8">
        @csrf
        {{-- STEP 1: IDENTITAS --}}
        <div data-wizard-step="1" class="space-y-4">
            <h3 class="text-base font-bold text-[#3B2E8A]">Identitas</h3>

            <div class="max-w-lg space-y-4">
                <div>
                    <label for="f-nama" class="block text-sm font-medium text-slate-800 mb-1.5">Nama Mahasiswa</label>
                    <input id="f-nama" type="text" value="{{ $user?->sipas_user_nama }}" readonly class="sipas-input bg-slate-50/70">
                </div>
                <div>
                    <label for="f-npm" class="block text-sm font-medium text-slate-800 mb-1.5">NPM</label>
                    <input id="f-npm" type="text" value="{{ $mahasiswa?->sipas_mahasiswa_npm }}" readonly class="sipas-input bg-slate-50/70">
                </div>
                <div>
                    <label for="f-angkatan" class="block text-sm font-medium text-slate-800 mb-1.5">Angkatan</label>
                    <input id="f-angkatan" type="text" value="{{ $mahasiswa?->sipas_mahasiswa_angkatan }}" readonly class="sipas-input bg-slate-50/70">
                </div>
            </div>
        </div>

        {{-- STEP 2: JALUR & JENIS SIDANG --}}
        <div data-wizard-step="2" class="hidden space-y-6">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A] mb-3">Jalur</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <label class="jalur-card cursor-pointer rounded-2xl {{ $selectedJalur === 'reguler' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }} bg-white p-5 flex items-center gap-4 transition">
                        <input type="radio" name="jalur" value="reguler" class="sr-only" {{ $selectedJalur === 'reguler' ? 'checked' : '' }}>
                        <span class="custom-radio flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                            <span class="custom-radio-dot {{ $selectedJalur === 'reguler' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                        </span>
                        <div class="flex-1 text-center pr-5">
                            <div class="text-sm font-bold text-[#3B2E8A]">Jalur Reguler</div>
                            <div class="mt-0.5 text-xs text-slate-500">Jalur reguler sesuai kurikulum.</div>
                        </div>
                    </label>

                    <label class="jalur-card cursor-pointer rounded-2xl {{ $selectedJalur === 'transfer' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }} bg-white p-5 flex items-center gap-4 transition">
                        <input type="radio" name="jalur" value="transfer" class="sr-only" {{ $selectedJalur === 'transfer' ? 'checked' : '' }}>
                        <span class="custom-radio flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                            <span class="custom-radio-dot {{ $selectedJalur === 'transfer' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                        </span>
                        <div class="flex-1 text-center pr-5">
                            <div class="text-sm font-bold text-[#3B2E8A]">Jalur Transfer</div>
                            <div class="mt-0.5 text-xs text-slate-500">Jalur transfer luar dengan penyetaraan penulisan ilmiah.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <h3 class="text-base font-bold text-[#3B2E8A] mb-3">Jenis Sidang</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <label class="jenis-card cursor-pointer rounded-2xl {{ $selectedJenis === 'skripsi' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }} bg-white p-5 flex items-center gap-4 transition">
                        <input type="radio" name="jenis_sidang" value="skripsi" class="sr-only" {{ $selectedJenis === 'skripsi' ? 'checked' : '' }}>
                        <span class="custom-radio flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                            <span class="custom-radio-dot {{ $selectedJenis === 'skripsi' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                        </span>
                        <div class="flex-1 text-center pr-5">
                            <div class="text-sm font-bold text-[#3B2E8A]">Sidang Skripsi</div>
                            <div class="mt-0.5 text-xs text-slate-500">Dengan dosen pembimbing dan judul skripsi.</div>
                        </div>
                    </label>

                    <label class="jenis-card cursor-pointer rounded-2xl {{ $selectedJenis === 'komprehensif' ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }} bg-white p-5 flex items-center gap-4 transition">
                        <input type="radio" name="jenis_sidang" value="komprehensif" class="sr-only" {{ $selectedJenis === 'komprehensif' ? 'checked' : '' }}>
                        <span class="custom-radio flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#FFBE0B]">
                            <span class="custom-radio-dot {{ $selectedJenis === 'komprehensif' ? '' : 'hidden' }} h-2.5 w-2.5 rounded-full bg-[#FFBE0B]"></span>
                        </span>
                        <div class="flex-1 text-center pr-5">
                            <div class="text-sm font-bold text-[#3B2E8A]">Sidang Komprehensif</div>
                            <div class="mt-0.5 text-xs text-slate-500">Memilih satu paket materi ujian.</div>
                        </div>
                    </label>
                </div>
            </div>
        </div>

        {{-- STEP 3: DETAIL SIDANG (Dynamic by Jalur & Jenis Sidang) --}}
        <div data-wizard-step="3" class="hidden space-y-5">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A]">Detail Sidang</h3>
                <p id="detail-sidang-subtitle" class="hidden mt-1 text-xs sm:text-sm text-slate-600">
                    Pilih satu paket materi ujian Komprehensif. Pilihan Anda disimpan sebagai snapshot pada pengajuan.
                </p>
            </div>

            {{-- Skripsi Fields --}}
            <div id="detail-skripsi-fields" class="max-w-lg space-y-4">
                <div>
                    <label for="f-pembimbing-skripsi" class="block text-sm font-medium text-slate-800 mb-1.5">Nama Dosen Pembimbing</label>
                    <input id="f-pembimbing-skripsi" type="text" name="dosen_pembimbing" value="{{ old('dosen_pembimbing') }}" placeholder="Contoh: Dr. Bambang Setiawan" class="sipas-input">
                </div>
                <div>
                    <label for="f-judul-skripsi" class="block text-sm font-medium text-slate-800 mb-1.5">Judul Skripsi</label>
                    <input id="f-judul-skripsi" type="text" name="judul_skripsi" value="{{ old('judul_skripsi') }}" placeholder="Tuliskan judul skripsi Anda" class="sipas-input">
                </div>
            </div>

            {{-- Komprehensif Paket Cards --}}
            <div id="detail-komprehensif-fields" class="hidden grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($pakets as $paket)
                    <label class="paket-card cursor-pointer rounded-2xl bg-white p-5 transition {{ (string) $selectedPaketId === (string) $paket->sipas_paket_id ? 'border-2 border-[#FFBE0B]' : 'border border-[#C7CCF0]' }}">
                        <input type="radio" name="paket_id" value="{{ $paket->sipas_paket_id }}" data-paket-nama="{{ $paket->sipas_paket_nama }}" class="sr-only" {{ (string) $selectedPaketId === (string) $paket->sipas_paket_id ? 'checked' : '' }}>
                        <div class="text-center text-base font-bold text-[#3B2E8A] mb-3">{{ $paket->sipas_paket_nama }}</div>
                        <ul class="space-y-1.5 text-xs text-slate-700 list-disc pl-4">
                            @foreach ($paket->sipas_paket_materi ?? [] as $subject)
                                <li>{{ $subject }}</li>
                            @endforeach
                        </ul>
                    </label>
                @endforeach
            </div>

            {{-- Transfer Additional Pembimbing PI Field --}}
            <div id="detail-transfer-pi-field" class="hidden max-w-lg">
                <label for="f-pembimbing-pi" class="block text-sm font-medium text-slate-800 mb-1.5">Nama Pembimbing Penulisan Ilmiah</label>
                <input id="f-pembimbing-pi" type="text" name="pembimbing_pi" value="{{ old('pembimbing_pi') }}" placeholder="Contoh: Dr. Ari Wibowo" class="sipas-input">
            </div>
        </div>

        {{-- STEP 4: UNGGAH BERKAS (Dynamic by Jalur & Jenis Sidang) --}}
        <div data-wizard-step="4" class="hidden space-y-5">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A]">Unggah Berkas</h3>
                <p class="mt-1 text-xs sm:text-sm text-slate-600">Unggah seluruh berkas persyaratan dalam format PDF, maksimal 10 MB per berkas.</p>
            </div>

            <div id="upload-slots-container" class="space-y-4">
                {{-- Dynamically rendered by JS based on Jalur & Jenis Sidang --}}
            </div>
        </div>

        {{-- STEP 5: KONFIRMASI --}}
        <div data-wizard-step="5" class="hidden space-y-5">
            <div>
                <h3 class="text-base font-bold text-[#3B2E8A]">Konfirmasi Pengajuan</h3>
                <p class="mt-1 text-xs sm:text-sm text-slate-600">Periksa kembali seluruh data dan berkas Anda sebelum mengirim pengajuan sidang.</p>
            </div>

            <div class="rounded-2xl border border-[#C7CCF0] bg-[#F9FAFF] p-5 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 text-sm">
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Nama Mahasiswa</div>
                        <div id="confirm-nama" class="mt-0.5 font-bold text-slate-900">{{ $user?->sipas_user_nama }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">NPM</div>
                        <div id="confirm-npm" class="mt-0.5 font-bold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_npm }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Angkatan</div>
                        <div id="confirm-angkatan" class="mt-0.5 font-bold text-slate-900">{{ $mahasiswa?->sipas_mahasiswa_angkatan }}</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Jalur Pendaftaran</div>
                        <div id="confirm-jalur" class="mt-0.5 font-bold text-slate-900">Jalur Reguler</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Jenis Sidang</div>
                        <div id="confirm-jenis" class="mt-0.5 font-bold text-slate-900">Sidang Skripsi</div>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Detail Sidang</div>
                        <div id="confirm-detail" class="mt-0.5 font-bold text-slate-900">-</div>
                    </div>
                </div>

                <div class="border-t border-[#DCE0FA] pt-4">
                    <div class="text-xs font-semibold text-[#3B2E8A] mb-2">Daftar Berkas Terunggah</div>
                    <ul id="confirm-files-list" class="space-y-1.5 text-xs text-slate-700"></ul>
                </div>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-[#C7CCF0] bg-white p-4 cursor-pointer">
                <input id="confirm-checkbox" name="konfirmasi" value="1" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-[#C7CCF0] text-[#3B2E8A] focus:ring-[#3B2E8A]">
                <span class="text-xs sm:text-sm text-slate-700">
                    Saya menyatakan bahwa seluruh data dan berkas persyaratan yang diunggah adalah benar dan sesuai dengan data akademik Universitas Gunadarma.
                </span>
            </label>
        </div>

        {{-- Navigation Buttons --}}
        <div class="mt-8 flex items-center justify-between gap-4">
            <button id="wizard-prev-btn" type="button" class="sipas-btn-secondary px-7">
                Kembali
            </button>
            <button id="wizard-next-btn" type="button" class="sipas-btn-primary px-8">
                Lanjut
            </button>
            <button id="wizard-submit-btn" type="submit" class="hidden sipas-btn-primary px-8">
                Kirim Pengajuan
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let currentStep = 1;
    const totalSteps = 5;
    const maxBytes = 10 * 1024 * 1024;
    const uploadedFiles = {};

    const documentConfigs = {
        'reguler-skripsi': [
            { key: 'krs', label: 'Kartu Rencana Studi (KRS)' },
            { key: 'workshop', label: 'Sertifikat Workshop' },
            { key: 'kursus', label: 'Sertifikat Kursus' },
            { key: 'manual_book', label: 'Manual Book' },
            { key: 'poster', label: 'Poster' },
        ],
        'reguler-komprehensif': [
            { key: 'krs', label: 'Kartu Rencana Studi (KRS)' },
            { key: 'workshop', label: 'Sertifikat Workshop' },
            { key: 'kursus', label: 'Sertifikat Kursus' },
        ],
        'transfer-skripsi': [
            { key: 'krs', label: 'Kartu Rencana Studi (KRS)' },
            { key: 'workshop', label: 'Sertifikat Workshop' },
            { key: 'kursus', label: 'Sertifikat Kursus' },
            { key: 'manual_book', label: 'Manual Book' },
            { key: 'poster', label: 'Poster' },
            { key: 'penyetaraan_pi', label: 'Lembar Pengesahan Penyetaraan Penulisan Ilmiah' },
            { key: 'ijazah_transfer', label: 'Ijazah Transfer Luar' },
            { key: 'konversi_nilai', label: 'Konversi Nilai' },
            { key: 'transkrip_d3', label: 'Transkrip D3' },
        ],
        'transfer-komprehensif': [
            { key: 'krs', label: 'Kartu Rencana Studi (KRS)' },
            { key: 'workshop', label: 'Sertifikat Workshop' },
            { key: 'kursus', label: 'Sertifikat Kursus' },
            { key: 'penyetaraan_pi', label: 'Lembar Pengesahan Penyetaraan Penulisan Ilmiah' },
            { key: 'ijazah_transfer', label: 'Ijazah Transfer Luar' },
            { key: 'konversi_nilai', label: 'Konversi Nilai' },
            { key: 'transkrip_d3', label: 'Transkrip D3' },
        ],
    };

    const getSelection = () => {
        const jalur = document.querySelector('input[name="jalur"]:checked')?.value || 'reguler';
        const jenis = document.querySelector('input[name="jenis_sidang"]:checked')?.value || 'skripsi';
        return { jalur, jenis, key: `${jalur}-${jenis}` };
    };

    const updateCardRadioStyles = (groupClass, inputName) => {
        document.querySelectorAll(`input[name="${inputName}"]`).forEach((radio) => {
            const card = radio.closest(`.${groupClass}`);
            const dot = card?.querySelector('.custom-radio-dot');
            if (!card) return;
            if (radio.checked) {
                card.classList.remove('border', 'border-[#C7CCF0]');
                card.classList.add('border-2', 'border-[#FFBE0B]');
                dot?.classList.remove('hidden');
            } else {
                card.classList.remove('border-2', 'border-[#FFBE0B]');
                card.classList.add('border', 'border-[#C7CCF0]');
                dot?.classList.add('hidden');
            }
        });
    };

    document.querySelectorAll('input[name="jalur"]').forEach((r) =>
        r.addEventListener('change', () => updateCardRadioStyles('jalur-card', 'jalur'))
    );
    document.querySelectorAll('input[name="jenis_sidang"]').forEach((r) =>
        r.addEventListener('change', () => updateCardRadioStyles('jenis-card', 'jenis_sidang'))
    );
    document.querySelectorAll('input[name="paket_id"]').forEach((r) =>
        r.addEventListener('change', () => updateCardRadioStyles('paket-card', 'paket_id'))
    );

    const renderStep3 = () => {
        const { jalur, jenis } = getSelection();
        const isSkripsi = jenis === 'skripsi';
        const isTransfer = jalur === 'transfer';

        document.getElementById('detail-skripsi-fields').classList.toggle('hidden', !isSkripsi);
        document.getElementById('detail-komprehensif-fields').classList.toggle('hidden', isSkripsi);
        document.getElementById('detail-sidang-subtitle').classList.toggle('hidden', isSkripsi);
        document.getElementById('detail-transfer-pi-field').classList.toggle('hidden', !isTransfer);
    };

    const formatBytes = (bytes) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const renderStep4 = () => {
        const { key } = getSelection();
        const slots = documentConfigs[key] || documentConfigs['reguler-skripsi'];
        const container = document.getElementById('upload-slots-container');

        container.innerHTML = slots.map((slot) => {
            const existing = uploadedFiles[slot.key];
            const hasError = existing?.error;
            const hasFile = existing && !existing.error;

            return `
                <div class="rounded-2xl border border-[#C7CCF0] bg-white p-4 sm:p-5">
                    <div class="text-sm font-semibold text-slate-800 mb-3">${slot.label}</div>
                    <label class="flex flex-col items-center justify-center rounded-xl border border-dashed ${hasError ? 'border-red-400 bg-red-50/40' : hasFile ? 'border-[#3B2E8A] bg-[#F4F5FC]/60' : 'border-[#C7CCF0] hover:border-[#3B2E8A] hover:bg-[#F9FAFF]'} px-4 py-5 cursor-pointer transition text-center">
                        <input type="file" name="files[${slot.key}]" accept="application/pdf,.pdf" data-slot-key="${slot.key}" class="sr-only">
                        <svg class="h-6 w-6 ${hasFile ? 'text-[#3B2E8A]' : 'text-slate-500'} mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="12" y1="18" x2="12" y2="12"/>
                            <line x1="9" y1="15" x2="15" y2="15"/>
                        </svg>
                        ${hasFile
                            ? `<div class="text-xs font-bold text-[#3B2E8A]">${existing.name} (${formatBytes(existing.size)})</div>
                               <div class="mt-0.5 text-[11px] text-slate-500">Klik untuk mengganti berkas</div>`
                            : `<div class="text-xs text-slate-500">Format PDF, maksimal 10 MB</div>`
                        }
                    </label>
                    ${hasError
                        ? `<div class="mt-3 flex justify-center">
                               <span class="inline-flex items-center rounded-full border border-red-400 bg-red-50 px-3.5 py-1 text-xs font-semibold text-red-600">
                                   ${existing.error}
                               </span>
                           </div>`
                        : ''
                    }
                </div>
            `;
        }).join('');

        container.querySelectorAll('input[type="file"]').forEach((input) => {
            const slotKey = input.getAttribute('data-slot-key');
            const existing = uploadedFiles[slotKey];
            if (existing?.file && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(existing.file);
                input.files = dt.files;
            }

            input.addEventListener('change', (e) => {
                const file = e.target.files?.[0];
                if (!file || !slotKey) return;

                if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                    uploadedFiles[slotKey] = { error: 'Format berkas harus PDF.' };
                } else if (file.size > maxBytes) {
                    uploadedFiles[slotKey] = { error: 'Ukuran berkas maksimal 10 MB.' };
                } else {
                    uploadedFiles[slotKey] = { name: file.name, size: file.size, file };
                }
                renderStep4();
            });
        });
    };

    const renderStep5 = () => {
        const { jalur, jenis, key } = getSelection();
        document.getElementById('confirm-nama').textContent = document.getElementById('f-nama').value || '-';
        document.getElementById('confirm-npm').textContent = document.getElementById('f-npm').value || '-';
        document.getElementById('confirm-angkatan').textContent = document.getElementById('f-angkatan').value || '-';
        document.getElementById('confirm-jalur').textContent = jalur === 'transfer' ? 'Jalur Transfer' : 'Jalur Reguler';
        document.getElementById('confirm-jenis').textContent = jenis === 'komprehensif' ? 'Sidang Komprehensif' : 'Sidang Skripsi';

        if (jenis === 'komprehensif') {
            const paketRadio = document.querySelector('input[name="paket_id"]:checked');
            const paket = paketRadio?.getAttribute('data-paket-nama') || 'Paket 1';
            const pi = document.getElementById('f-pembimbing-pi')?.value;
            document.getElementById('confirm-detail').textContent = jalur === 'transfer' && pi ? `${paket} (PI: ${pi})` : paket;
        } else {
            const judul = document.getElementById('f-judul-skripsi')?.value || 'Belum diisi';
            const dosbing = document.getElementById('f-pembimbing-skripsi')?.value || 'Belum diisi';
            document.getElementById('confirm-detail').textContent = `${judul} — ${dosbing}`;
        }

        const slots = documentConfigs[key] || documentConfigs['reguler-skripsi'];
        document.getElementById('confirm-files-list').innerHTML = slots.map((slot) => {
            const f = uploadedFiles[slot.key];
            const statusText = f && !f.error
                ? `<span class="font-semibold text-emerald-700">${f.name} (${formatBytes(f.size)})</span>`
                : `<span class="text-red-500">Belum diunggah</span>`;
            return `<li class="flex items-center justify-between gap-3 rounded-xl bg-white border border-slate-200 px-3.5 py-2">
                <span class="font-medium text-slate-800">${slot.label}</span>
                ${statusText}
            </li>`;
        }).join('');
    };

    const goToStep = (step) => {
        currentStep = Math.max(1, Math.min(totalSteps, step));

        document.querySelectorAll('[data-wizard-step]').forEach((el) => {
            el.classList.toggle('hidden', Number(el.getAttribute('data-wizard-step')) !== currentStep);
        });

        document.querySelectorAll('[data-step-indicator]').forEach((el) => {
            const s = Number(el.getAttribute('data-step-indicator'));
            const circle = el.querySelector('[data-step-circle]');
            const text = el.querySelector('[data-step-text]');
            const isCurrent = s === currentStep;
            const isPast = s < currentStep;

            circle.className = `flex h-8 w-8 items-center justify-center rounded-full border text-xs font-bold transition ${
                isCurrent
                    ? 'border-[#3B2E8A] bg-[#3B2E8A] text-white'
                    : isPast
                        ? 'border-[#3B2E8A] bg-[#DCE0FA] text-[#3B2E8A]'
                        : 'border-[#C7CCF0] bg-white text-[#3B2E8A]'
            }`;
            text.className = `text-xs sm:text-sm font-semibold transition ${
                isCurrent ? 'text-[#3B2E8A]' : 'text-slate-500'
            }`;
        });

        if (currentStep === 3) renderStep3();
        if (currentStep === 4) renderStep4();
        if (currentStep === 5) renderStep5();

        document.getElementById('wizard-next-btn').classList.toggle('hidden', currentStep === totalSteps);
        document.getElementById('wizard-submit-btn').classList.toggle('hidden', currentStep !== totalSteps);
    };

    document.getElementById('wizard-prev-btn').addEventListener('click', () => {
        if (currentStep === 1) {
            window.location.href = "{{ route('mahasiswa.pengajuan.index') }}";
        } else {
            goToStep(currentStep - 1);
        }
    });

    document.getElementById('wizard-next-btn').addEventListener('click', () => {
        goToStep(currentStep + 1);
    });

    document.getElementById('sipas-submission-form').addEventListener('submit', (e) => {
        const checked = document.getElementById('confirm-checkbox')?.checked;
        if (!checked) {
            e.preventDefault();
            alert('Silakan centang pernyataan konfirmasi terlebih dahulu.');
        }
    });

    goToStep(1);
});
</script>
@endpush
