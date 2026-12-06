@php
    $initialWatchedHref = auth()->check()
        ? route('watched-locations.index', ['adm4' => $initialAdm4])
        : route('login');
@endphp

<x-layout.public-shell title="Prakiraan Cuaca 3 Harian BMKG | Siagatara">
    <div
        x-data="weatherExplorer({
            initialAdm4: @js($initialAdm4),
            weatherApiBase: @js(url('/api/v1/weather')),
            regionsApiBase: @js(url('/api/v1/regions')),
            watchedBaseUrl: @js(route('watched-locations.index')),
            loginUrl: @js(route('login')),
            isAuthenticated: @js(auth()->check()),
        })"
        class="w-full space-y-5 px-4 py-5 sm:px-6"
    >
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Prakiraan Cuaca Desa 3 Harian</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Pilih lokasi populer atau telusuri hingga tingkat kelurahan/desa (<span class="font-mono text-telemetry">adm4</span>) untuk melihat prakiraan resmi BMKG.
                </p>
            </div>

            <a
                href="{{ $initialWatchedHref }}"
                :href="watchedCtaHref"
                class="inline-flex h-9 items-center justify-center rounded-sm border border-brand-primary bg-brand-primary px-4 text-label font-semibold text-text-on-dark transition-colors hover:bg-shell-dark-elevated"
            >
                + Simpan ke Wilayah Pantauan
            </a>
        </div>

        <x-ui.card class="space-y-4">
            <x-weather.shortcut-bar :locations="$popularLocations" />
            <div class="border-t border-border-hairline pt-4">
                <x-weather.region-cascade-select />
            </div>
        </x-ui.card>

        <div
            x-show="forecast && forecast.is_stale"
            x-cloak
            class="rounded-sm border border-semantic-nowcast-border bg-semantic-nowcast-bg px-4 py-3 text-label text-semantic-nowcast-ink"
        >
            Menampilkan data prakiraan cuaca dari cache sementara karena koneksi ke server BMKG sedang melambat.
        </div>

        <div x-show="loading" class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="h-44 animate-pulse rounded-md border border-border-dark bg-shell-dark/90 lg:col-span-5"></div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:col-span-7">
                <div class="h-44 animate-pulse rounded-md border border-border-hairline bg-bg-surface"></div>
                <div class="h-44 animate-pulse rounded-md border border-border-hairline bg-bg-surface"></div>
                <div class="h-44 animate-pulse rounded-md border border-border-hairline bg-bg-surface"></div>
            </div>
        </div>

        <div x-show="!loading && errorMessage" x-cloak>
            <x-ui.card class="border-semantic-seismic/40 bg-semantic-seismic-tint text-semantic-seismic-ink">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-title font-semibold">Prakiraan Belum Tersedia</p>
                        <p class="mt-1 text-body" x-text="errorMessage"></p>
                    </div>
                    <x-ui.button type="button" variant="secondary" size="sm" @click="fetchWeather(activeAdm4)">
                        Coba Muat Ulang
                    </x-ui.button>
                </div>
            </x-ui.card>
        </div>

        <div x-show="!loading && forecast" x-cloak class="space-y-5">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="rounded-md border border-border-dark bg-shell-dark p-5 text-text-on-dark lg:col-span-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-dark pb-3">
                        <span class="rounded-sm border border-border-dark bg-shell-dark-elevated px-2 py-0.5 font-mono text-telemetry font-telemetry text-text-on-dark-muted">
                            Saat Ini · <span x-text="forecast?.location?.adm4_code || activeAdm4"></span>
                        </span>
                        <span class="font-mono text-telemetry font-telemetry text-text-on-dark-muted" x-text="formatSyncTime(forecast?.synced_at)"></span>
                    </div>

                    <h2 class="mt-3 text-headline font-semibold text-text-on-dark" x-text="forecast?.location?.village || 'Wilayah Terpilih'"></h2>
                    <p class="text-label font-normal text-text-on-dark-muted">
                        <span x-text="forecast?.location?.district"></span>,
                        <span x-text="forecast?.location?.regency"></span>,
                        <span x-text="forecast?.location?.province"></span>
                    </p>

                    <div class="mt-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3">
                            <template x-if="forecast?.current?.icon_url">
                                <img :src="forecast.current.icon_url" :alt="forecast.current.weather_desc" class="h-14 w-14 shrink-0">
                            </template>
                            <div>
                                <p class="font-mono text-display font-telemetry leading-none">
                                    <span x-text="forecast?.current?.temperature_c ?? '-'"></span>°C
                                </p>
                                <p class="mt-1 text-body text-text-on-dark-muted" x-text="forecast?.current?.weather_desc || '-'"></p>
                            </div>
                        </div>

                        <div class="space-y-1 text-right font-mono text-telemetry font-telemetry text-text-on-dark-muted">
                            <p>Kelembapan: <span class="text-text-on-dark" x-text="(forecast?.current?.humidity_pct ?? '-') + '%'"></span></p>
                            <p>Angin: <span class="text-text-on-dark" x-text="(forecast?.current?.wind_speed_kmh ?? '-') + ' km/j ' + (forecast?.current?.wind_direction ?? '')"></span></p>
                            <p>Awan: <span class="text-text-on-dark" x-text="(forecast?.current?.cloud_cover_pct ?? '-') + '%'"></span></p>
                        </div>
                    </div>
                </div>

                <x-weather.forecast-day-card />
            </div>

            <x-charts.temperature-chart />

            <x-weather.hourly-breakdown />
        </div>
    </div>
</x-layout.public-shell>
