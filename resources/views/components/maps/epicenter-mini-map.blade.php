@props([
    'earthquake',
])

<x-ui.card padding="p-0" class="overflow-hidden">
    <div class="flex items-center justify-between border-b border-border-hairline bg-bg-surface px-4 py-3">
        <h2 class="text-title font-semibold text-text-primary">Peta Episenter Gempa</h2>
        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
            {{ \App\Support\TelemetryFormatter::formatCoordinates((float) $earthquake->latitude, (float) $earthquake->longitude) }}
        </span>
    </div>

    <div
        data-epicenter-map
        data-lat="{{ $earthquake->latitude }}"
        data-lng="{{ $earthquake->longitude }}"
        data-magnitude="{{ $earthquake->magnitude }}"
        data-region="{{ $earthquake->region }}"
        data-depth="{{ $earthquake->depth_km }}"
        class="siagatara-map h-[300px] w-full bg-bg-map-sea sm:h-[360px]"
    >
        <div data-epicenter-map-canvas class="h-full w-full"></div>
    </div>

    <div class="border-t border-border-hairline bg-bg-subtle px-4 py-2 font-mono text-telemetry font-telemetry text-text-secondary">
        Peta: OpenStreetMap · Titik episenter berdasarkan koordinat resmi BMKG
    </div>
</x-ui.card>
