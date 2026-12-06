@php
    $user = auth()->user();
    $watchedCount = $shellWatchedCount ?? 0;
    $compactFreshness = $shellCompactFreshnessLabel ?? 'Belum sync';
    $reportCtaHref = $user ? route('reports.create') : route('login');

    $navItems = [
        ['label' => 'Beranda', 'href' => route('home'), 'active' => request()->routeIs('home')],
        ['label' => 'Arsip Gempa', 'href' => route('earthquakes.index'), 'active' => request()->routeIs('earthquakes.*')],
        ['label' => 'Prakiraan Cuaca', 'href' => route('weather.index'), 'active' => request()->routeIs('weather.*')],
        ['label' => 'Peringatan Dini', 'href' => route('weather-alerts.index'), 'active' => request()->routeIs('weather-alerts.*')],
        ['label' => 'Laporan Warga', 'href' => route('reports.index'), 'active' => request()->routeIs('reports.index')],
        ['label' => 'Wilayah Pantauan', 'href' => route('watched-locations.index'), 'active' => request()->routeIs('watched-locations.*')],
    ];
@endphp

<header x-data="{ mobileDrawerOpen: false, accountOpen: false }" class="sticky top-0 z-[1100] border-b border-border-dark bg-shell-dark text-text-on-dark">
    {{-- Desktop 56px Full-Width Top Bar --}}
    <div class="mx-auto hidden h-14 w-full max-w-[1440px] items-center justify-between gap-4 px-6 lg:flex">
        <div class="flex items-center gap-4">
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 text-text-on-dark focus:outline-none">
                <span class="flex h-7 w-7 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated">
                    <x-ui.brand-logo class="h-4 w-4" />
                </span>
                <span class="text-title font-semibold tracking-tight">Siagatara</span>
            </a>

            <nav class="flex items-center gap-1" aria-label="Navigasi utama">
                @foreach ($navItems as $item)
                    <a
                        href="{{ $item['href'] }}"
                        class="whitespace-nowrap rounded-sm px-2.5 py-1.5 text-label font-semibold transition-colors {{ $item['active'] ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted hover:bg-shell-dark-elevated/60 hover:text-text-on-dark' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-2.5">
            <span
                aria-label="{{ $compactFreshness }}"
                title="{{ $compactFreshness }}"
                class="inline-flex h-9 w-9 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated"
            >
                <span class="h-2.5 w-2.5 rounded-full {{ $shellLatestSyncAt ? 'bg-semantic-verified' : 'bg-semantic-nowcast-border' }}" aria-hidden="true"></span>
            </span>

            @auth
                <div class="relative">
                    <button
                        type="button"
                        @click="accountOpen = !accountOpen"
                        @click.outside="accountOpen = false"
                        class="inline-flex h-9 items-center gap-2 rounded-sm border border-border-dark bg-shell-dark-elevated px-2.5 text-label font-semibold text-text-on-dark hover:border-border-strong"
                    >
                        <span class="max-w-[120px] truncate">{{ $user->name }}</span>
                        <span class="rounded-sm bg-shell-dark px-1.5 py-0.5 font-mono text-telemetry font-telemetry text-text-on-dark-muted">{{ $watchedCount }}/5</span>
                        <svg class="h-3.5 w-3.5 text-text-on-dark-muted" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="m4 6 4 4 4-4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div
                        x-show="accountOpen"
                        x-cloak
                        class="absolute right-0 mt-1.5 w-56 rounded-sm border border-border-dark bg-shell-dark-elevated py-1 text-label text-text-on-dark"
                    >
                        <div class="border-b border-border-dark px-3 py-2">
                            <p class="truncate font-semibold">{{ $user->name }}</p>
                            <p class="truncate font-mono text-telemetry text-text-on-dark-muted">{{ $user->email }}</p>
                        </div>
                        <a href="{{ route('watched-locations.index') }}" class="flex items-center justify-between px-3 py-2 hover:bg-shell-dark">
                            <span>Wilayah Pantauan</span>
                            <span class="font-mono text-telemetry font-telemetry text-text-on-dark-muted">{{ $watchedCount }}/5</span>
                        </a>
                        <a href="{{ route('my-reports.index') }}" class="block px-3 py-2 hover:bg-shell-dark">
                            Laporan Saya
                        </a>
                        <a href="{{ route('profile.edit') }}" class="block px-3 py-2 hover:bg-shell-dark">
                            Profil Akun
                        </a>
                        <a href="{{ route('profile.api-tokens.index') }}" class="block px-3 py-2 hover:bg-shell-dark">
                            API Token Sanctum
                        </a>
                        @if ($user->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 text-semantic-nowcast-bg hover:bg-shell-dark">
                                Panel Admin
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-border-dark pt-1">
                            @csrf
                            <button type="submit" class="w-full px-3 py-2 text-left text-text-on-dark-muted hover:bg-shell-dark hover:text-text-on-dark">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="inline-flex h-9 items-center rounded-sm border border-border-dark bg-shell-dark-elevated px-3 text-label font-semibold text-text-on-dark hover:border-border-strong">
                    Masuk
                </a>
            @endauth

            <a href="{{ $reportCtaHref }}" class="inline-flex h-9 items-center whitespace-nowrap rounded-sm bg-semantic-seismic px-3.5 text-label font-semibold text-white transition-colors hover:bg-semantic-seismic-ink">
                Kirim Laporan Kondisi
            </a>
        </div>
    </div>

    {{-- Mobile & Tablet (< lg) 52px Top Bar --}}
    <div class="mx-auto flex h-[52px] w-full max-w-[1440px] items-center justify-between gap-2 px-4 sm:px-6 lg:hidden">
        <a href="{{ route('home') }}" class="flex items-center gap-2 text-text-on-dark">
            <span class="flex h-6 w-6 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated">
                <x-ui.brand-logo class="h-3.5 w-3.5" />
            </span>
            <span class="text-title font-semibold">Siagatara</span>
        </a>

        <div class="flex items-center gap-2">
            <span
                aria-label="{{ $compactFreshness }}"
                title="{{ $compactFreshness }}"
                class="inline-flex h-8 w-8 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated"
            >
                <span class="h-2 w-2 rounded-full {{ $shellLatestSyncAt ? 'bg-semantic-verified' : 'bg-semantic-nowcast-border' }}" aria-hidden="true"></span>
            </span>

            <button
                type="button"
                @click="mobileDrawerOpen = !mobileDrawerOpen"
                :aria-expanded="mobileDrawerOpen.toString()"
                aria-label="Buka menu navigasi"
                class="inline-flex h-8 w-8 items-center justify-center rounded-sm border border-border-dark bg-shell-dark-elevated text-text-on-dark"
            >
                <svg x-show="!mobileDrawerOpen" class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M2.5 4.5h11M2.5 8h11M2.5 11.5h11" stroke-linecap="round" />
                </svg>
                <svg x-show="mobileDrawerOpen" x-cloak class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m4 4 8 8m0-8-8 8" stroke-linecap="round" />
                </svg>
            </button>
        </div>
    </div>

    <x-layout.navbar-mobile-drawer
        :user="$user"
        :watched-count="$watchedCount"
        :report-cta-href="$reportCtaHref"
    />
</header>
