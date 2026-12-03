@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'riwayat',
])

@section('title', 'Riwayat Pengajuan – SIPAS')
@section('page_title', 'Riwayat Pengajuan')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Riwayat Pengajuan</h2>
        <p class="mt-1 text-sm text-slate-600">Seluruh pengajuan sidang yang pernah Anda buat.</p>
    </div>

    <div class="sipas-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-[#C7CCF0] text-xs font-bold text-[#3B2E8A]">
                        <th class="px-5 py-4">No. Pengajuan</th>
                        <th class="px-5 py-4">Jenis Sidang</th>
                        <th class="px-5 py-4">Jalur</th>
                        <th class="px-5 py-4">Tanggal Pengajuan</th>
                        <th class="px-5 py-4">Pembaruan Terakhir</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse ($riwayat as $row)
                        <tr class="hover:bg-[#F9FAFF] transition">
                            <td class="px-5 py-4 font-semibold text-slate-900 whitespace-nowrap">{{ $row->kode_pengajuan }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $row->sipas_pendaftaran_kategori_sidang }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $row->sipas_pendaftaran_jalur }}</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $row->sipas_pendaftaran_tanggal_daftar?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</td>
                            <td class="px-5 py-4 whitespace-nowrap">{{ $row->sipas_pendaftaran_diubah_pada?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</td>
                            <td class="px-5 py-4 whitespace-nowrap"><x-status-badge :status="$row->status?->sipas_status_nama ?? 'Menunggu'" /></td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <a href="{{ route('mahasiswa.riwayat.show', $row) }}" class="font-semibold text-[#3B2E8A] hover:underline">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-xs sm:text-sm text-slate-500">
                                Anda belum memiliki riwayat pengajuan sidang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
