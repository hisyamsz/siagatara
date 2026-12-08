@props([
    'title' => 'Panel Admin | Siagatara',
])

@php
    $user = auth()->user();
    $pendingCount = $adminPendingReportsCount ?? 0;
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ adminDrawerOpen: false }" class="min-h-screen bg-bg-canvas font-sans text-body text-text-primary antialiased">
    {{-- Desktop Fixed 220px Dark Graphite Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-[220px] flex-col border-r border-border-dark bg-shell-dark text-text-on-dark lg:flex">
        <div class="flex h-14 items-center gap-2.5 border-b border-border-dark px-4">
            <span class="flex h-7 w-7 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated">
                <x-ui.brand-logo class="h-4 w-4" />
            </span>
            <div class="min-w-0">
                <p class="truncate text-title font-semibold leading-tight">Siagatara</p>
                <p class="text-telemetry text-text-on-dark-muted">Panel Admin</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3 py-4" aria-label="Navigasi admin">
            <x-layout.admin-nav-links :pending-count="$pendingCount" />
        </nav>

        @if ($user)
            <div class="border-t border-border-dark px-3 py-3 text-label">
                <p class="truncate font-semibold text-text-on-dark">{{ $user->name }}</p>
                <p class="truncate font-mono text-telemetry text-text-on-dark-muted">{{ $user->email }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="w-full rounded-sm border border-border-dark bg-shell-dark-elevated px-2.5 py-1.5 text-left text-label text-text-on-dark-muted hover:text-text-on-dark">
                        Keluar
                    </button>
                </form>
            </div>
        @endif
    </aside>

    {{-- Mobile Top Bar + Slide-Over Drawer (< lg) --}}
    <header class="sticky top-0 z-40 flex h-[52px] items-center justify-between border-b border-border-dark bg-shell-dark px-4 text-text-on-dark lg:hidden">
        <div class="flex items-center gap-2">
            <span class="flex h-6 w-6 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated">
                <x-ui.brand-logo class="h-3.5 w-3.5" />
            </span>
            <span class="text-title font-semibold">Admin Siagatara</span>
        </div>

        <button
            type="button"
            @click="adminDrawerOpen = !adminDrawerOpen"
            class="inline-flex h-8 items-center gap-1.5 rounded-sm border border-border-dark bg-shell-dark-elevated px-2.5 text-label font-semibold text-text-on-dark"
            aria-label="Buka menu admin"
        >
            <span>Menu</span>
            <span class="rounded-sm bg-semantic-nowcast px-1.5 py-0.5 font-mono text-telemetry font-telemetry text-white">{{ $pendingCount }}</span>
        </button>
    </header>

    <div
        x-show="adminDrawerOpen"
        x-cloak
        class="border-b border-border-dark bg-shell-dark-elevated px-4 py-3 text-text-on-dark lg:hidden"
    >
        <nav class="space-y-1" aria-label="Navigasi admin seluler">
            <x-layout.admin-nav-links :pending-count="$pendingCount" />
        </nav>
    </div>

    {{-- Main Workspace --}}
    <div class="flex min-h-screen flex-col lg:pl-[220px]">
        <main class="flex-1">
            {{ $slot }}
        </main>

        <x-layout.bmkg-footer />
    </div>
</body>
</html>
