<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Masuk Akun | Siagatara' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-bg-canvas font-sans text-body text-text-primary antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-border-dark bg-shell-dark text-text-on-dark">
            <div class="mx-auto flex h-14 w-full max-w-[1440px] items-center justify-between px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-text-on-dark">
                    <span class="flex h-7 w-7 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated">
                        <x-ui.brand-logo class="h-4 w-4" />
                    </span>
                    <span class="text-title font-semibold tracking-tight">Siagatara</span>
                </a>

                <a href="{{ route('home') }}" class="text-label font-semibold text-text-on-dark-muted hover:text-text-on-dark">
                    Kembali ke Beranda
                </a>
            </div>
        </header>

        <main class="flex flex-1 flex-col items-center justify-center px-4 py-8 sm:px-6">
            <div class="w-full max-w-md rounded-md border border-border-hairline bg-bg-surface p-6">
                {{ $slot }}
            </div>
        </main>

        <x-layout.bmkg-footer />
    </div>
</body>
</html>
