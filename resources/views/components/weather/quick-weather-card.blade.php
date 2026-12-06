@props([
    'target',
    'forecast' => null,
])

@php
    $current = $forecast['current'] ?? null;
    $adm4 = $target['adm4'];
@endphp

<x-ui.card
    data-quick-weather
    data-adm4="{{ $adm4 }}"
    data-api-url="{{ url('/api/v1/weather/'.rawurlencode($adm4)) }}"
    data-cached="{{ $current ? 'true' : 'false' }}"
>
    <div class="flex items-start justify-between gap-3 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">{{ $target['label'] }}</h2>
            <p class="font-mono text-telemetry font-telemetry text-text-secondary">
                {{ $target['sublabel'] }} · {{ $adm4 }}
            </p>
        </div>

        <x-ui.button variant="secondary" size="sm" href="{{ route('weather.index', ['adm4' => $adm4]) }}">
            Lihat Prakiraan
        </x-ui.button>
    </div>

    <div data-quick-weather-body class="mt-4">
        @if ($current)
            <div class="flex items-center justify-between gap-4 rounded-sm bg-shell-dark p-3.5 text-text-on-dark">
                <div class="flex items-center gap-3">
                    @if (!empty($current['icon_url']))
                        <img src="{{ $current['icon_url'] }}" alt="{{ $current['weather_desc'] ?? 'Cuaca' }}" class="h-10 w-10 shrink-0">
                    @endif
                    <div>
                        <p class="font-mono text-headline font-semibold font-telemetry">
                            {{ $current['temperature_c'] ?? '-' }}°C
                        </p>
                        <p class="text-label font-normal text-text-on-dark-muted">
                            {{ $current['weather_desc'] ?? 'Prakiraan tersedia' }}
                        </p>
                    </div>
                </div>

                <div class="text-right font-mono text-telemetry font-telemetry text-text-on-dark-muted">
                    <p>Kelembapan {{ $current['humidity_pct'] ?? '-' }}%</p>
                    <p class="mt-0.5">Angin {{ $current['wind_speed_kmh'] ?? '-' }} km/j {{ $current['wind_direction'] ?? '' }}</p>
                </div>
            </div>
        @else
            <div data-quick-weather-skeleton class="flex items-center justify-between gap-4 rounded-sm border border-border-hairline bg-bg-subtle p-3.5">
                <div class="space-y-1.5">
                    <p class="text-label font-semibold text-text-primary">Memuat prakiraan cuaca BMKG...</p>
                    <p class="font-mono text-telemetry font-telemetry text-text-secondary">
                        Mengambil data untuk kode wilayah {{ $adm4 }}
                    </p>
                </div>
                <span class="h-4 w-4 animate-spin rounded-full border-2 border-brand-primary border-t-transparent" aria-hidden="true"></span>
            </div>
        @endif
    </div>
</x-ui.card>
