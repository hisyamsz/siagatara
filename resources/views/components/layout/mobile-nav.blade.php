@php
    $tabs = [
        [
            'label' => 'Beranda',
            'href' => route('home'),
            'active' => request()->routeIs('home'),
            'icon' => 'home',
        ],
        [
            'label' => 'Cuaca',
            'href' => route('weather.index'),
            'active' => request()->routeIs('weather.*'),
            'icon' => 'weather',
        ],
        [
            'label' => 'Pantauan',
            'href' => route('watched-locations.index'),
            'active' => request()->routeIs('watched-locations.*'),
            'icon' => 'watched',
        ],
        [
            'label' => 'Laporan',
            'href' => route('reports.index'),
            'active' => request()->routeIs('reports.*'),
            'icon' => 'report',
        ],
    ];
@endphp

<nav aria-label="Navigasi bawah" class="fixed inset-x-0 bottom-0 z-[1100] grid h-[60px] grid-cols-4 border-t border-border-dark bg-shell-dark text-text-on-dark lg:hidden">
    @foreach ($tabs as $tab)
        <a
            href="{{ $tab['href'] }}"
            class="relative flex flex-col items-center justify-center gap-1 text-telemetry font-medium {{ $tab['active'] ? 'bg-shell-dark-elevated text-text-on-dark' : 'text-text-on-dark-muted' }}"
        >
            @if ($tab['active'])
                <span class="absolute inset-x-3 top-0 h-0.5 bg-semantic-nowcast-border" aria-hidden="true"></span>
            @endif

            @if ($tab['icon'] === 'home')
                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M2.5 7.2 8 2.5l5.5 4.7V13.5H9.8V9.6H6.2v3.9H2.5V7.2Z" stroke-linejoin="round" />
                </svg>
            @elseif ($tab['icon'] === 'weather')
                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4.5 11.5h7.2a2.3 2.3 0 0 0 .3-4.6A3.4 3.4 0 0 0 5.4 6a2.8 2.8 0 0 0-.9 5.5Z" stroke-linejoin="round" />
                </svg>
            @elseif ($tab['icon'] === 'watched')
                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M8 14s4.5-3.9 4.5-7.4a4.5 4.5 0 1 0-9 0C3.5 10.1 8 14 8 14Z" />
                    <circle cx="8" cy="6.6" r="1.4" />
                </svg>
            @else
                <svg class="h-4 w-4" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <rect x="2.5" y="2.5" width="11" height="11" rx="2" />
                    <path d="M5.5 6.2h5M5.5 8.8h5M5.5 11.2h3" stroke-linecap="round" />
                </svg>
            @endif

            <span class="font-sans">{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>
