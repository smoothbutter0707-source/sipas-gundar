@extends('layouts.app', [
    'role' => 'mahasiswa',
    'activeMenu' => 'notifikasi',
    'unreadCount' => $unreadCount ?? 0,
])

@section('title', 'Notifikasi – SIPAS')
@section('page_title', 'Notifikasi')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl sm:text-3xl font-bold text-slate-950 tracking-tight">Notifikasi</h2>
        <p id="unread-summary" class="mt-1 text-sm text-slate-600">{{ $unreadCount }} notifikasi belum dibaca.</p>
    </div>

    <div class="space-y-4">
        @forelse ($notifications as $notif)
            @php $isUnread = ! $notif->sipas_notifikasi_sudah_dibaca; @endphp
            <article data-notif-card
                     data-unread="{{ $isUnread ? 'true' : 'false' }}"
                     class="rounded-2xl border p-5 sm:p-6 shadow-[0_4px_14px_rgba(59,46,138,0.06)] transition {{ $isUnread ? 'border-[#7C82DB] bg-[#D5D8FA]/70' : 'border-[#C7CCF0] bg-white' }}">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <span data-unread-dot class="mt-1.5 h-3 w-3 shrink-0 rounded-full bg-[#FFBE0B] {{ $isUnread ? '' : 'hidden' }}"></span>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-[#3B2E8A]">{{ $notif->sipas_notifikasi_judul ?? 'Pembaruan SIPAS' }}</h3>
                            <p class="mt-1 text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $notif->sipas_notifikasi_pesan }}</p>
                            <p class="mt-1.5 text-xs text-slate-500">{{ $notif->sipas_notifikasi_tanggal?->translatedFormat('d F Y \p\u\k\u\l H.i') }} WIB</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:flex-col sm:items-end">
                        @if ($isUnread)
                            <form action="{{ route('mahasiswa.notifikasi.read', $notif) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="rounded-full border border-[#C7CCF0] bg-white px-4 py-1.5 text-xs font-semibold text-[#3B2E8A] transition hover:bg-slate-50 cursor-pointer">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif
                        @if ($notif->sipas_pendaftaran_id)
                            <a href="{{ route('mahasiswa.riwayat.show', $notif->sipas_pendaftaran_id) }}"
                               class="sipas-btn-primary px-4 py-1.5 text-xs">
                                Buka Pengajuan
                            </a>
                        @else
                            <a href="{{ route('mahasiswa.pengajuan.index') }}"
                               class="sipas-btn-primary px-4 py-1.5 text-xs">
                                Buka Pengajuan
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="sipas-card p-6 text-center text-xs sm:text-sm text-slate-500">
                Belum ada notifikasi untuk Anda.
            </div>
        @endforelse
    </div>

    {{-- Pagination Footer --}}
    <div class="flex items-center justify-end gap-3 pt-2">
        @if ($notifications->onFirstPage())
            <span class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Sebelumnya</span>
        @else
            <a href="{{ $notifications->previousPageUrl() }}" class="sipas-btn-secondary px-5 py-2 text-xs sm:text-sm">Sebelumnya</a>
        @endif

        @if ($notifications->hasMorePages())
            <a href="{{ $notifications->nextPageUrl() }}" class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm">Berikutnya</a>
        @else
            <span class="sipas-btn-primary px-5 py-2 text-xs sm:text-sm opacity-50 cursor-not-allowed">Berikutnya</span>
        @endif
    </div>
</div>
@endsection
