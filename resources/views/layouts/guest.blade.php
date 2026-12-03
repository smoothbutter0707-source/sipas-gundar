<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SIPAS – Sistem Informasi Pendaftaran Sidang Sarjana')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F7F8FC] text-slate-900 antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
