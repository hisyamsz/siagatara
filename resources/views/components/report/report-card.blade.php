@props([
    'report',
    'compact' => false,
])

@php
    $severityVariant = match ($report->severity->value) {
        'tinggi' => 'seismic',
        'sedang' => 'nowcast',
        default => 'aman',
    };

    $displayTime = $report->verified_at ?? $report->created_at;
@endphp

<article class="rounded-md border border-border-hairline bg-bg-surface {{ $compact ? 'p-3.5' : 'p-4 sm:p-5' }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
            <x-ui.badge variant="citizen">{{ $report->category->label() }}</x-ui.badge>
            <x-ui.badge :variant="$severityVariant">Dampak {{ $report->severity->label() }}</x-ui.badge>
        </div>

        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
            {{ \App\Support\TelemetryFormatter::formatWib($displayTime, 'd M, H:i') }}
        </span>
    </div>

    <h3 class="mt-2.5 text-title font-semibold text-text-primary">
        {{ $report->location_name }}
    </h3>

    <p class="mt-1 text-body text-text-secondary {{ $compact ? 'line-clamp-2' : '' }}">
        {{ $report->description }}
    </p>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border-hairline pt-2.5 text-telemetry">
        <div class="flex flex-wrap items-center gap-2 font-mono font-telemetry text-text-secondary">
            <span>{{ \App\Support\TelemetryFormatter::formatCoordinates((float) $report->latitude, (float) $report->longitude) }}</span>
            @if ($report->user)
                <span>·</span>
                <span class="font-sans text-label font-normal text-text-secondary">Pelapor: {{ $report->user->name }}</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($report->earthquake)
                <a href="{{ route('earthquakes.show', $report->earthquake) }}" class="font-semibold text-brand-primary hover:underline">
                    Gempa M{{ number_format((float) $report->earthquake->magnitude, 1, '.', '') }}
                </a>
            @endif
            @if ($report->weatherAlert)
                <a href="{{ route('weather-alerts.index') }}" class="font-semibold text-semantic-nowcast-ink hover:underline">
                    {{ $report->weatherAlert->province ?? 'Peringatan Cuaca' }}
                </a>
            @endif
        </div>
    </div>
</article>
