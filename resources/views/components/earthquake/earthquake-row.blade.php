@props([
    'earthquake',
])

@php
    $magStyle = \App\Support\TelemetryFormatter::magnitudeStyle((float) $earthquake->magnitude);
@endphp

<article class="flex flex-col gap-3 rounded-md border border-border-hairline bg-bg-surface p-4 transition-colors hover:border-border-strong sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3.5">
        <div class="flex h-12 w-14 shrink-0 flex-col items-center justify-center rounded-sm {{ $magStyle['bgClass'] }}">
            <span class="font-mono text-title font-semibold font-telemetry leading-none">
                {{ number_format((float) $earthquake->magnitude, 1, '.', '') }}
            </span>
            <span class="mt-0.5 font-mono text-telemetry">M</span>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('earthquakes.show', $earthquake) }}" class="text-title font-semibold text-text-primary hover:text-brand-primary hover:underline">
                    {{ $earthquake->region }}
                </a>
                <x-ui.badge variant="neutral">{{ $earthquake->source_type->label() }}</x-ui.badge>
                @if ($earthquake->felt_mmi)
                    <x-ui.badge variant="nowcast">MMI {{ $earthquake->felt_mmi }}</x-ui.badge>
                @endif
            </div>

            <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-telemetry font-telemetry text-text-secondary">
                <span>{{ \App\Support\TelemetryFormatter::formatWib($earthquake->occurred_at) }}</span>
                <span>Kedalaman {{ $earthquake->depth_km }} km</span>
                <span>{{ \App\Support\TelemetryFormatter::formatCoordinates((float) $earthquake->latitude, (float) $earthquake->longitude) }}</span>
                @if (($earthquake->verified_reports_count ?? 0) > 0)
                    <span class="text-semantic-citizen">{{ $earthquake->verified_reports_count }} laporan warga</span>
                @endif
            </div>
        </div>
    </div>

    <div class="flex shrink-0 items-center justify-end">
        <x-ui.button variant="secondary" size="sm" href="{{ route('earthquakes.show', $earthquake) }}">
            Detail Episenter
        </x-ui.button>
    </div>
</article>
