@props([
    'item',
])

@php
    use App\Support\TelemetryFormatter;

    $location = $item['location'];
    $weather = $item['weather'];
    $proximity = $item['proximity'];
    $nowcast = $item['nowcast'];
    $current = is_array($weather) ? ($weather['current'] ?? null) : null;
    $hasCoordinates = $location->latitude !== null && $location->longitude !== null;
@endphp

<x-ui.card class="flex h-full flex-col justify-between gap-4">
    <div class="space-y-3">
        {{-- Card Header: Label & Hierarchy --}}
        <div class="flex items-start justify-between gap-2 border-b border-border-hairline pb-3">
            <div class="min-w-0">
                <h2 class="truncate text-title font-semibold text-text-primary">{{ $location->label }}</h2>
                <p class="mt-0.5 text-label text-text-secondary">
                    {{ $location->village }}, {{ $location->district }}, {{ $location->regency }}, {{ $location->province }}
                </p>
            </div>
            <span class="shrink-0 rounded-sm border border-border-hairline bg-bg-subtle px-2 py-0.5 font-mono text-telemetry font-telemetry text-text-secondary">
                {{ $location->adm4_code }}
            </span>
        </div>

        {{-- Current Weather Block --}}
        <div class="flex items-center justify-between gap-3 rounded-sm border border-border-hairline bg-bg-subtle/60 px-3.5 py-3">
            @if (is_array($current))
                <div class="flex items-center gap-3">
                    @if (! empty($current['icon_url']))
                        <img
                            src="{{ $current['icon_url'] }}"
                            alt="{{ $current['weather_desc'] ?? 'Ikon cuaca BMKG' }}"
                            class="h-11 w-11 shrink-0 object-contain"
                            loading="lazy"
                        >
                    @endif
                    <div>
                        <p class="text-[32px] leading-none font-mono font-telemetry font-semibold text-brand-primary">
                            {{ $current['temperature_c'] ?? '-' }}°C
                        </p>
                        <p class="mt-1 text-label font-semibold text-text-primary">
                            {{ $current['weather_desc'] ?? 'Cuaca Terkini' }}
                        </p>
                    </div>
                </div>
                <div class="text-right text-telemetry text-text-secondary">
                    <p>Kelembaban</p>
                    <p class="mt-0.5 font-mono font-telemetry font-semibold text-text-primary">{{ $current['humidity_pct'] ?? '-' }}%</p>
                </div>
            @else
                <div class="flex w-full items-center justify-between">
                    <div>
                        <p class="text-[32px] leading-none font-mono font-telemetry font-semibold text-brand-primary">--°C</p>
                        <p class="mt-1 text-label text-text-secondary">Belum disinkronkan</p>
                    </div>
                    <span class="text-telemetry text-text-secondary">Data belum tersedia</span>
                </div>
            @endif
        </div>

        {{-- Dual-Encoded Alert Badges --}}
        <div class="flex flex-wrap items-center gap-2">
            @if ($proximity['is_near_epicenter'])
                <x-ui.badge variant="dekat-episenter">Dekat Episenter (&lt; 150 km)</x-ui.badge>
            @endif

            @if ($nowcast['is_alert'])
                <a
                    href="{{ route('weather-alerts.index', ['province' => $nowcast['canonical_province']]) }}"
                    class="inline-flex items-center hover:opacity-90"
                >
                    <x-ui.badge variant="waspada-cuaca">
                        Waspada Cuaca · {{ $nowcast['scope_label'] }}
                    </x-ui.badge>
                </a>
            @else
                <x-ui.badge variant="aman">Kondisi Normal · Tidak Ada Nowcast</x-ui.badge>
            @endif
        </div>

        {{-- Proximity & Coordinates Telemetry --}}
        <dl class="space-y-1.5 border-t border-border-hairline pt-3 text-label">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-text-secondary">Jarak Episenter</dt>
                <dd class="font-mono font-telemetry font-semibold text-text-primary">
                    @if (! $hasCoordinates)
                        <span class="font-sans font-normal text-text-secondary">Menunggu sinkronisasi koordinat</span>
                    @elseif ($proximity['distance_km'] !== null)
                        {{ number_format($proximity['distance_km'], 1) }} km
                    @else
                        <span class="font-sans font-normal text-text-secondary">Belum ada data gempa</span>
                    @endif
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
                <dt class="text-text-secondary">Sinkronisasi</dt>
                <dd class="font-mono text-telemetry font-telemetry text-text-secondary">
                    {{ TelemetryFormatter::formatCompactSync($location->weather_synced_at) }}
                </dd>
            </div>
        </dl>
    </div>

    {{-- Card Footer Actions --}}
    <div class="flex items-center justify-between gap-2 border-t border-border-hairline pt-3">
        <form
            method="POST"
            action="{{ route('watched-locations.sync', $location) }}"
            x-data="{ syncing: false }"
            @submit="syncing = true"
        >
            @csrf
            <button
                type="submit"
                :disabled="syncing"
                class="inline-flex h-8 items-center justify-center gap-1.5 rounded-sm border border-brand-primary/30 bg-brand-primary-tint px-3 text-label font-semibold text-brand-primary transition-colors hover:bg-brand-primary hover:text-text-on-dark disabled:opacity-60"
            >
                <svg
                    x-show="syncing"
                    x-cloak
                    class="h-3.5 w-3.5 animate-spin text-brand-primary"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                </svg>
                <span x-text="syncing ? 'Menyinkronkan...' : 'Sync Now'">Sync Now</span>
            </button>
        </form>

        <form
            method="POST"
            action="{{ route('watched-locations.destroy', $location) }}"
            onsubmit="return confirm('Hapus wilayah pantauan ini dari daftar Anda?');"
        >
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="muted" size="sm">
                Hapus
            </x-ui.button>
        </form>
    </div>
</x-ui.card>
