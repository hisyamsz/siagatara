@props([
    'title' => 'Siagatara | Portal Pemantauan Kebencanaan & Cuaca Nusantara',
    'description' => 'Portal informasi gempa bumi, prakiraan cuaca desa 3 harian, peringatan dini nowcast BMKG, dan laporan kondisi warga terverifikasi.',
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">

    <title>{{ $title }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-canvas font-sans text-body text-text-primary antialiased">
    <div class="flex min-h-screen flex-col pb-[60px] lg:pb-0">
        <x-layout.navbar />

        @isset($ticker)
            {{ $ticker }}
        @endisset

        <main class="mx-auto w-full max-w-[1440px] flex-1">
            {{ $slot }}
        </main>

        <x-layout.bmkg-footer />
    </div>

    <x-layout.mobile-nav />
</body>
</html>
