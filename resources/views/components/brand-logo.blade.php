@props(['size' => 'md'])

@php
    $imgSize = $size === 'sm' ? 'h-9 w-9' : 'h-11 w-11';
@endphp

<a href="{{ route('landing') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 text-white group']) }}>
    <img src="{{ asset('images/logo-gunadarma.png') }}" alt="Logo Universitas Gunadarma" class="{{ $imgSize }} object-contain shrink-0 transition-transform group-hover:scale-105">
    <div class="leading-tight">
        <div class="text-base font-bold tracking-wide text-white">SIPAS</div>
        <div class="text-sm font-semibold text-white">Universitas Gunadarma</div>
    </div>
</a>
