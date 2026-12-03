@props(['status' => 'Menunggu', 'outline' => false])

@php
    $normalized = strtolower(trim($status));
    $classes = match ($normalized) {
        'menunggu' => 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]',
        'diproses' => 'bg-[#DBEAFE] text-[#1D4ED8] border-[#BFDBFE]',
        'perlu perbaikan' => 'bg-[#FEE2E2] text-[#DC2626] border-[#FECACA]',
        'ditolak', 'nonaktif', 'tidak lengkap' => $outline
            ? 'bg-white text-[#DC2626] border-[#F87171]'
            : 'bg-[#FEE2E2] text-[#DC2626] border-[#FECACA]',
        'selesai', 'memenuhi persyaratan', 'aktif', 'lengkap', 'dibuka' => $outline
            ? 'bg-[#DCFCE7] text-[#15803D] border-[#4ADE80]'
            : 'bg-[#DCFCE7] text-[#15803D] border-[#BBF7D0]',
        'belum diperiksa' => 'bg-white text-slate-700 border-slate-300',
        'ditutup' => 'bg-slate-100 text-slate-600 border-slate-300',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center justify-center rounded-full border px-3 py-0.5 text-xs font-semibold whitespace-nowrap {$classes}"]) }}>
    {{ $status }}
</span>
