@props([
    'earthquakes' => [],
    'reports' => [],
    'highlightEarthquake' => null,
])

<x-ui.card padding="p-0" class="overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline bg-bg-surface px-4 py-3">
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                data-map-toggle="earthquakes"
                aria-pressed="true"
                class="inline-flex items-center gap-1.5 rounded-sm border border-shell-dark bg-shell-dark px-2.5 py-1 text-label font-semibold text-text-on-dark transition-colors"
            >
                <span class="h-2.5 w-2.5 rounded-full bg-semantic-seismic" aria-hidden="true"></span>
                <span>Layer 1 · Gempa BMKG</span>
                <span class="font-mono text-telemetry font-telemetry text-text-on-dark-muted">({{ count($earthquakes) }})</span>
            </button>

            <button
                type="button"
                data-map-toggle="reports"
                aria-pressed="true"
                class="inline-flex items-center gap-1.5 rounded-sm border border-semantic-citizen bg-semantic-citizen px-2.5 py-1 text-label font-semibold text-white transition-colors"
            >
                <span class="h-2.5 w-2.5 rounded-sm border border-white/70 bg-white/20" aria-hidden="true"></span>
                <span>Layer 2 · Laporan Warga</span>
                <span class="font-mono text-telemetry font-telemetry text-white/90">({{ count($reports) }})</span>
            </button>
        </div>

        <button
            type="button"
            data-map-reset
            class="inline-flex items-center gap-1 rounded-sm border border-border-strong bg-bg-surface px-2.5 py-1 text-label font-semibold text-text-primary hover:bg-bg-subtle"
        >
            Fokus Indonesia
        </button>
    </div>

    <div
        data-home-map
        data-earthquakes='@json($earthquakes)'
        data-reports='@json($reports)'
        data-highlight-id="{{ $highlightEarthquake?->id ?? '' }}"
        class="siagatara-map h-[395px] w-full bg-bg-map-sea sm:h-[460px] lg:h-[740px] xl:h-[800px]"
    >
        <div data-home-map-canvas class="h-full w-full"></div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border-hairline bg-bg-subtle px-4 py-2.5 text-telemetry text-text-secondary">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-semantic-verified" aria-hidden="true"></span>
                <span class="font-mono font-telemetry">M &lt; 4.5</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-semantic-nowcast" aria-hidden="true"></span>
                <span class="font-mono font-telemetry">M 4.5–5.4</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-semantic-seismic" aria-hidden="true"></span>
                <span class="font-mono font-telemetry">M &ge; 5.5</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-sm bg-semantic-citizen" aria-hidden="true"></span>
                <span>Laporan Warga Terverifikasi</span>
            </span>
        </div>
        <span class="font-mono font-telemetry">Peta: OpenStreetMap · Data: BMKG</span>
    </div>
</x-ui.card>
