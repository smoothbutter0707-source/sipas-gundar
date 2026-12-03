@extends('layouts.app', [
    'role' => 'super-admin',
    'activeMenu' => 'manajemen-admin',
])

@section('title', 'Manajemen Akun Admin – SIPAS')
@section('page_title', 'Manajemen Admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Manajemen Akun Admin</h2>
            <p class="mt-1 text-sm text-slate-600">Kelola akun admin yang bertugas memverifikasi registrasi dan pengajuan sidang.</p>
        </div>

        <button id="btn-open-add-admin" type="button" class="sipas-btn-primary shrink-0">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
            </svg>
            Tambah Admin
        </button>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-700">
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">Nama Tampilan</th>
                        <th class="px-5 py-4">Email</th>
                        <th class="px-5 py-4">Status Aktif SIPAS</th>
                        <th class="px-5 py-4">Tanggal Ditambahkan</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="admin-accounts-tbody" class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($admins as $admin)
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-4 font-medium text-slate-900 whitespace-nowrap">{{ $admin->sipas_user_nama }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $admin->sipas_user_email }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="text-xs sm:text-sm font-semibold {{ $admin->sipas_user_aktif ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $admin->sipas_user_aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $admin->created_at?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                            data-edit-admin
                                            data-update-url="{{ route('super-admin.admin.update', $admin) }}"
                                            data-nama="{{ $admin->sipas_user_nama }}"
                                            data-email="{{ $admin->sipas_user_email }}"
                                            class="rounded-full border border-[#C7CCF0] bg-white px-4 py-1 text-xs font-semibold text-[#3B2E8A] transition hover:bg-[#F4F5FC] cursor-pointer">
                                        Ubah
                                    </button>
                                    <form action="{{ route('super-admin.admin.toggle-status', $admin) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="rounded-full border px-4 py-1 text-xs font-semibold transition cursor-pointer {{ $admin->sipas_user_aktif ? 'border-red-400 bg-red-50 text-red-700 hover:bg-red-100' : 'border-emerald-500 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                            {{ $admin->sipas_user_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Belum ada akun Admin yang ditambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Tambah / Ubah Admin --}}
<dialog id="admin-modal" class="m-auto w-full max-w-md rounded-2xl border border-[#C7CCF0] bg-white p-6 shadow-2xl backdrop:bg-slate-900/40">
    <h3 id="admin-modal-title" class="text-lg font-bold text-[#3B2E8A]">Tambah Akun Admin</h3>
    <p class="mt-1 text-xs text-slate-500">Masukkan detail akun admin pengelola SIPAS.</p>

    <form id="admin-modal-form" action="{{ route('super-admin.admin.store') }}" method="POST" class="mt-5 space-y-4">
        @csrf
        <input id="admin-modal-method" type="hidden" name="_method" value="POST" disabled>

        <div>
            <label for="modal-admin-nama" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Nama Tampilan</label>
            <input id="modal-admin-nama" type="text" name="nama" required placeholder="Contoh: Siti Aminah" class="sipas-input">
        </div>
        <div>
            <label for="modal-admin-email" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Email</label>
            <input id="modal-admin-email" type="email" name="email" required placeholder="nama@staff.gunadarma.ac.id" class="sipas-input">
        </div>
        <div id="modal-admin-password-wrap">
            <label for="modal-admin-password" class="block text-xs sm:text-sm font-medium text-slate-800 mb-1.5">Password Awal</label>
            <input id="modal-admin-password" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter" class="sipas-input">
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2">
            <button id="admin-modal-cancel" type="button" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">Batal</button>
            <button type="submit" class="sipas-btn-primary px-6 py-2 text-xs sm:text-sm">Simpan</button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('admin-modal');
    const modalTitle = document.getElementById('admin-modal-title');
    const form = document.getElementById('admin-modal-form');
    const methodInput = document.getElementById('admin-modal-method');
    const namaInput = document.getElementById('modal-admin-nama');
    const emailInput = document.getElementById('modal-admin-email');
    const passwordWrap = document.getElementById('modal-admin-password-wrap');
    const passwordInput = document.getElementById('modal-admin-password');
    const storeUrl = @json(route('super-admin.admin.store'));

    document.getElementById('btn-open-add-admin')?.addEventListener('click', () => {
        modalTitle.textContent = 'Tambah Akun Admin';
        form.action = storeUrl;
        methodInput.disabled = true;
        namaInput.value = '';
        emailInput.value = '';
        passwordInput.value = '';
        passwordWrap.classList.remove('hidden');
        passwordInput.required = true;
        passwordInput.disabled = false;
        modal.showModal();
    });

    document.querySelectorAll('[data-edit-admin]').forEach((btn) => {
        btn.addEventListener('click', () => {
            modalTitle.textContent = 'Ubah Akun Admin';
            form.action = btn.getAttribute('data-update-url');
            methodInput.value = 'PUT';
            methodInput.disabled = false;
            namaInput.value = btn.getAttribute('data-nama') || '';
            emailInput.value = btn.getAttribute('data-email') || '';
            passwordWrap.classList.add('hidden');
            passwordInput.required = false;
            passwordInput.disabled = true;
            modal.showModal();
        });
    });

    document.getElementById('admin-modal-cancel')?.addEventListener('click', () => modal.close());
});
</script>
@endpush
