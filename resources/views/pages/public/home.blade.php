<x-layout.public-shell title="Siagatara | Portal Pemantauan Gempa, Cuaca & Laporan Warga">
    @if ($latestActiveAlert)
        <x-slot:ticker>
            <x-layout.nowcast-ticker
                :latest-alert="$latestActiveAlert"
                :active-provinces-count="$activeProvincesCount"
            />
        </x-slot:ticker>
    @endif

    <div class="w-full px-4 py-5 sm:px-6">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[440px_minmax(0,1fr)] lg:items-start">
            {{-- 1. Highlight Earthquake (first on mobile & top-left on desktop) --}}
            <div class="lg:col-start-1">
                <x-earthquake.autogempa-card :earthquake="$highlightEarthquake" />
            </div>

            {{-- 2. Dominant Two-Layer Map (second on mobile for Three-Second Viewport, fluid right column on desktop) --}}
            <section class="lg:col-start-2 lg:row-span-3 lg:row-start-1">
                <x-maps.interactive-map
                    :earthquakes="$mapEarthquakes"
                    :reports="$mapReports"
                    :highlight-earthquake="$highlightEarthquake"
                />
            </section>

            {{-- 3. Non-Blocking Quick Weather Widget --}}
            <div class="lg:col-start-1">
                <x-weather.quick-weather-card
                    :target="$quickWeatherTarget"
                    :forecast="$quickWeatherData"
                />
            </div>

            {{-- 4. Verified Citizen Reports Preview --}}
            <section class="space-y-3 lg:col-start-1">
                <div class="flex items-center justify-between">
                    <h2 class="text-headline font-semibold text-text-primary">Laporan Warga Terverifikasi</h2>
                    <a href="{{ route('reports.index') }}" class="text-label font-semibold text-brand-primary hover:underline">
                        Lihat Semua
                    </a>
                </div>

                @forelse ($verifiedReports as $report)
                    <x-report.report-card :report="$report" :compact="true" />
                @empty
                    <x-ui.empty-state
                        title="Belum Ada Laporan Terverifikasi"
                        description="Laporan kondisi warga yang telah diverifikasi moderator akan tampil di sini."
                    >
                        <x-slot:action>
                            <x-ui.button variant="danger" size="sm" href="{{ auth()->check() ? route('reports.create') : route('login') }}">
                                Kirim Laporan Kondisi
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @endforelse
            </section>
        </div>
    </div>
</x-layout.public-shell>
