@props([
    'initialLat' => null,
    'initialLng' => null,
    'centerLat' => -2.5,
    'centerLng' => 118.0,
    'zoom' => 5,
    'epicenter' => null,
    'latInputId' => 'report-latitude',
    'lngInputId' => 'report-longitude',
])

@php
    $config = [
        'initialLat' => $initialLat,
        'initialLng' => $initialLng,
        'centerLat' => $centerLat,
        'centerLng' => $centerLng,
        'zoom' => $zoom,
        'epicenter' => $epicenter,
        'latInputId' => $latInputId,
        'lngInputId' => $lngInputId,
    ];
@endphp

<div data-pin-picker='@json($config)' class="flex h-full flex-col gap-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Tentukan Titik Lokasi di Peta</h2>
            <p class="text-label text-text-secondary">
                Klik langsung pada peta atau geser penanda biru untuk menetapkan koordinat kejadian lapangan.
            </p>
        </div>
        <button
            type="button"
            data-geolocate-btn
            class="inline-flex h-8 items-center gap-1.5 rounded-sm border border-border-strong bg-bg-surface px-3 text-label font-semibold text-text-primary transition-colors hover:bg-bg-subtle"
        >
            <svg class="h-3.5 w-3.5 text-semantic-citizen" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="8" cy="8" r="4.5" />
                <path d="M8 1.5v2M8 12.5v2M1.5 8h2M12.5 8h2" stroke-linecap="round" />
            </svg>
            <span>Gunakan Lokasi Saya</span>
        </button>
    </div>

    <div
        data-pin-map
        class="siagatara-map h-[340px] w-full rounded-md border border-border-hairline bg-bg-subtle lg:h-[460px]"
    ></div>

    <div class="flex flex-wrap items-center justify-between gap-2 rounded-sm border border-border-hairline bg-bg-subtle/60 px-3 py-2 text-label">
        <span data-pin-status class="text-telemetry text-text-secondary">
            @if ($initialLat !== null && $initialLat !== '' && $initialLng !== null && $initialLng !== '')
                Titik terpilih: <span class="font-mono font-telemetry text-text-primary">{{ $initialLat }}, {{ $initialLng }}</span>
            @else
                Belum ada titik dipilih — klik pada peta untuk menandai lokasi.
            @endif
        </span>

        <div class="flex items-center gap-3 text-telemetry text-text-secondary">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block h-2.5 w-2.5 rounded-[2px] bg-semantic-citizen"></span>
                <span>Titik Laporan</span>
            </span>
            @if ($epicenter)
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block h-2.5 w-2.5 rounded-full bg-semantic-seismic"></span>
                    <span>Episenter Gempa</span>
                </span>
            @endif
        </div>
    </div>
</div>
