<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIPAS – Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F8FC] text-slate-900 antialiased">
@php
    $authUser = auth()->user();
    $derivedRole = match ($authUser?->sipas_user_role) {
        'Super Admin' => 'super-admin',
        'Admin' => 'admin',
        default => 'mahasiswa',
    };
    $role = $role ?? $derivedRole;
    $activeMenu = $activeMenu ?? 'dashboard';
    if (! isset($unreadCount)) {
        $unreadCount = ($authUser && $authUser->isMahasiswa())
            ? $authUser->notifikasi()->where('sipas_notifikasi_sudah_dibaca', false)->count()
            : 0;
    }

    $defaultProfiles = [
        'mahasiswa' => ['name' => 'Mahasiswa', 'label' => 'Mahasiswa', 'notifRoute' => route('mahasiswa.notifikasi'), 'profilRoute' => route('mahasiswa.profil')],
        'admin' => ['name' => 'Admin', 'label' => 'Admin', 'notifRoute' => route('admin.pengajuan.index'), 'profilRoute' => route('admin.profil')],
        'super-admin' => ['name' => 'Super Admin', 'label' => 'Super Admin', 'notifRoute' => route('super-admin.pengajuan.index'), 'profilRoute' => route('super-admin.profil')],
    ];
    $profile = $defaultProfiles[$role] ?? $defaultProfiles['mahasiswa'];
    $userName = $userName ?? $authUser?->sipas_user_nama ?? $profile['name'];
    $userRoleLabel = $userRoleLabel ?? $authUser?->sipas_user_role ?? $profile['label'];
    $userInitial = strtoupper(mb_substr($userName, 0, 1));

    $menus = match ($role) {
        'admin' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => route('admin.dashboard'), 'icon' => 'grid'],
            ['key' => 'pengajuan', 'label' => 'Daftar Pengajuan', 'href' => route('admin.pengajuan.index'), 'icon' => 'document'],
            ['key' => 'laporan', 'label' => 'Laporan', 'href' => route('admin.laporan'), 'icon' => 'chart'],
            ['key' => 'registrasi', 'label' => 'Daftar Registrasi', 'href' => route('admin.registrasi.index'), 'icon' => 'user-plus'],
            ['key' => 'kelola-website', 'label' => 'Kelola Website', 'href' => route('admin.kelola-website'), 'icon' => 'edit'],
            ['key' => 'profil', 'label' => 'Profil', 'href' => route('admin.profil'), 'icon' => 'user'],
        ],
        'super-admin' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => route('super-admin.dashboard'), 'icon' => 'grid'],
            ['key' => 'pengajuan', 'label' => 'Daftar Pengajuan', 'href' => route('super-admin.pengajuan.index'), 'icon' => 'document'],
            ['key' => 'laporan', 'label' => 'Laporan', 'href' => route('super-admin.laporan'), 'icon' => 'chart'],
            ['key' => 'manajemen-admin', 'label' => 'Manajemen Admin', 'href' => route('super-admin.manajemen-admin'), 'icon' => 'users'],
            ['key' => 'paket-komprehensif', 'label' => 'Paket Komprehensif', 'href' => route('super-admin.paket-komprehensif'), 'icon' => 'cube'],
            ['key' => 'kelola-website', 'label' => 'Kelola Website', 'href' => route('super-admin.kelola-website'), 'icon' => 'edit'],
            ['key' => 'profil', 'label' => 'Profil', 'href' => route('super-admin.profil'), 'icon' => 'user'],
        ],
        default => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => route('mahasiswa.dashboard'), 'icon' => 'grid'],
            ['key' => 'pengajuan', 'label' => 'Pengajuan Sidang', 'href' => route('mahasiswa.pengajuan.index'), 'icon' => 'document'],
            ['key' => 'riwayat', 'label' => 'Riwayat Pengajuan', 'href' => route('mahasiswa.riwayat'), 'icon' => 'clock'],
            ['key' => 'notifikasi', 'label' => 'Notifikasi', 'href' => route('mahasiswa.notifikasi'), 'icon' => 'bell'],
            ['key' => 'profil', 'label' => 'Profil', 'href' => route('mahasiswa.profil'), 'icon' => 'user'],
        ],
    };
@endphp

<div class="min-h-screen flex">
    {{-- Mobile Backdrop --}}
    <div id="sipas-sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/50 backdrop-blur-[1px] lg:hidden"></div>

    {{-- Left Fixed Sidebar --}}
    <aside id="sipas-sidebar"
           class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col justify-between bg-[#3B2E8A] px-4 py-6 text-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 shrink-0">
        <div>
            <div class="flex items-center justify-between px-2 mb-9">
                <a href="{{ route('landing') }}" class="block leading-tight">
                    <div class="text-base font-bold tracking-wide text-white">SIPAS</div>
                    <div class="text-sm font-semibold text-white/95">Universitas Gunadarma</div>
                </a>
                <button id="sipas-sidebar-close" type="button" class="rounded-lg p-1.5 text-white/80 hover:bg-white/10 lg:hidden" aria-label="Tutup menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <nav aria-label="Menu Utama" class="space-y-1.5">
                @foreach ($menus as $item)
                    @php $isActive = $activeMenu === $item['key']; @endphp
                    <a href="{{ $item['href'] }}"
                       class="flex items-center gap-3 rounded-xl px-4 py-3 text-[15px] transition {{ $isActive ? 'bg-[#FFBE0B] text-slate-900 font-semibold shadow-sm' : 'text-white/90 font-medium hover:bg-white/10' }}">
                        @switch($item['icon'])
                            @case('grid')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                </svg>
                                @break
                            @case('document')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                    <polyline points="14 2 14 8 20 8"/>
                                    <line x1="8" y1="13" x2="16" y2="13"/>
                                    <line x1="8" y1="17" x2="13" y2="17"/>
                                </svg>
                                @break
                            @case('clock')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <circle cx="12" cy="12" r="9"/>
                                    <polyline points="12 7 12 12 15.5 14"/>
                                </svg>
                                @break
                            @case('bell')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6 6 0 1 0-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
                                </svg>
                                @break
                            @case('chart')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <line x1="18" y1="20" x2="18" y2="10" stroke-linecap="round"/>
                                    <line x1="12" y1="20" x2="12" y2="4" stroke-linecap="round"/>
                                    <line x1="6" y1="20" x2="6" y2="14" stroke-linecap="round"/>
                                </svg>
                                @break
                            @case('user-plus')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <line x1="19" y1="8" x2="19" y2="14" stroke-linecap="round"/>
                                    <line x1="22" y1="11" x2="16" y2="11" stroke-linecap="round"/>
                                </svg>
                                @break
                            @case('users')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                                @break
                            @case('cube')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                                </svg>
                                @break
                            @case('edit')
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                                @break
                            @default
                                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                        @endswitch
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- Bottom User Pill Card --}}
        <div class="relative mt-6">
            <div id="sipas-user-menu"
                 class="hidden absolute bottom-full left-0 right-0 mb-2 rounded-2xl border border-[#C7CCF0] bg-white p-2 text-slate-800 shadow-xl">
                <div class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun Saya</div>
                <a href="{{ $profile['profilRoute'] }}" class="flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-[#F4F5FC]">
                    <span>Profil ({{ $userRoleLabel }})</span>
                </a>
                <div class="my-1 border-t border-slate-100"></div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 cursor-pointer">
                        Keluar
                    </button>
                </form>
            </div>

            <button id="sipas-user-menu-trigger" type="button"
                    class="w-full rounded-2xl bg-white px-4 py-3 text-center shadow-sm transition hover:bg-slate-50 cursor-pointer"
                    title="Klik untuk membuka menu akun">
                <div class="text-sm font-bold text-[#3B2E8A] truncate">{{ $userName }}</div>
                <div class="text-xs font-medium text-[#3B2E8A]/80">{{ $userRoleLabel }}</div>
            </button>
        </div>
    </aside>

    {{-- Main Workspace Column --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Top Bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-8">
            <div class="flex items-center gap-3">
                <button id="sipas-sidebar-open" type="button" class="rounded-xl p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-base sm:text-lg font-bold text-slate-900">@yield('page_title', 'Dashboard')</h1>
            </div>

            <div class="flex items-center gap-4">
                <a href="{{ $profile['notifRoute'] }}" class="relative rounded-full p-2 text-slate-600 transition hover:bg-slate-100" aria-label="Notifikasi">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6 6 0 1 0-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($unreadCount > 0)
                        <span class="absolute -top-0.5 -right-0.5 flex h-5 w-5 items-center justify-center rounded-full bg-[#FFBE0B] text-[11px] font-bold text-slate-900 shadow-xs">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>

                <a href="{{ $profile['profilRoute'] }}"
                   class="flex h-10 w-10 items-center justify-center rounded-full bg-[#DCE0FA] text-sm font-bold text-[#3B2E8A] transition hover:ring-2 hover:ring-[#3B2E8A]/30"
                   title="Profil {{ $userName }}">
                    {{ $userInitial }}
                </a>
            </div>
        </header>

        {{-- Page Body --}}
        <main class="flex-1 p-5 sm:p-8 lg:px-10 lg:py-8">
            <div class="mx-auto max-w-6xl">
                @if (session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-medium text-emerald-700">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm font-medium text-red-700">
                        {{ session('error') }}
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
