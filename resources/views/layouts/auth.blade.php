<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIPAS – Universitas Gunadarma')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F8FC] text-slate-900 antialiased">
    @php
        $activeAuthTab = $activeAuthTab ?? 'login';
    @endphp
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        {{-- Left Visual Brand Panel --}}
        <div class="relative hidden lg:flex flex-col justify-between p-8 xl:p-10 text-white overflow-hidden">
            <img src="{{ asset('images/campus-bg.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover object-center z-0">
            <div class="absolute inset-0 bg-[#4A3B99]/70 z-10"></div>

            <div class="relative z-20">
                <x-brand-logo />
            </div>

            <div class="relative z-20 max-w-sm pb-4">
                <h1 class="text-4xl xl:text-[46px] font-bold leading-tight tracking-tight text-white">
                    Satu portal untuk seluruh administrasi pendaftaran sidang sarjana.
                </h1>
            </div>
        </div>

        {{-- Right Interactive Panel --}}
        <div class="flex flex-col min-h-screen bg-[#F7F8FC] px-4 py-6 sm:px-8 lg:px-12">
            {{-- Mobile Brand Header --}}
            <div class="flex items-center justify-between lg:hidden mb-4">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5 text-[#3B2E8A]">
                    <img src="{{ asset('images/logo-gunadarma.png') }}" alt="Logo Universitas Gunadarma" class="h-8 w-8 object-contain">
                    <div class="leading-tight">
                        <div class="text-sm font-bold">SIPAS</div>
                        <div class="text-[11px] font-medium text-slate-500">Universitas Gunadarma</div>
                    </div>
                </a>
            </div>

            {{-- Floating Top Navigation Pill --}}
            <header class="flex justify-center lg:justify-end">
                <nav aria-label="Navigasi Portal" class="inline-flex flex-wrap items-center gap-1 sm:gap-2 rounded-full bg-white border border-[#E2E6F8] px-3 py-1.5 shadow-[0_6px_20px_rgba(59,46,138,0.08)]">
                    <a href="{{ route('landing') }}#status-pengajuan"
                       class="rounded-full px-4 py-2 text-xs sm:text-sm font-semibold text-[#3B2E8A] transition hover:bg-[#F1F3FC]">
                        Status Pengajuan
                    </a>
                    <a href="{{ route('landing') }}#cara-daftar"
                       class="rounded-full px-4 py-2 text-xs sm:text-sm font-semibold text-[#3B2E8A] transition hover:bg-[#F1F3FC]">
                        Cara Daftar
                    </a>
                    <a href="{{ route('login') }}"
                       class="rounded-full px-5 py-2 text-xs sm:text-sm font-semibold transition {{ $activeAuthTab === 'login' ? 'bg-[#3B2E8A] text-white shadow-sm' : 'text-[#3B2E8A] hover:bg-[#F1F3FC]' }}">
                        Login
                    </a>
                    <a href="{{ route('register') }}"
                       class="rounded-full px-5 py-2 text-xs sm:text-sm font-semibold transition {{ $activeAuthTab === 'register' ? 'bg-[#3B2E8A] text-white shadow-sm' : 'text-[#3B2E8A] hover:bg-[#F1F3FC]' }}">
                        Registrasi
                    </a>
                </nav>
            </header>

            {{-- Centered Card Container --}}
            <main class="flex-1 flex items-center justify-center py-8 sm:py-12">
                <div class="w-full max-w-[440px]">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
