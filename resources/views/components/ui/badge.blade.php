@props([
    'variant' => 'neutral',
    'showIcon' => true,
])

@php
    $styles = [
        'dekat-episenter' => 'bg-semantic-seismic-tint text-semantic-seismic-ink border border-semantic-seismic/30',
        'seismic' => 'bg-semantic-seismic-tint text-semantic-seismic-ink border border-semantic-seismic/30',
        'rejected' => 'bg-semantic-seismic-tint text-semantic-seismic-ink border border-semantic-seismic/30',
        'waspada-cuaca' => 'bg-semantic-nowcast-bg text-semantic-nowcast-ink border border-semantic-nowcast-border',
        'nowcast' => 'bg-semantic-nowcast-bg text-semantic-nowcast-ink border border-semantic-nowcast-border',
        'pending' => 'bg-semantic-nowcast-bg text-semantic-nowcast-ink border border-semantic-nowcast-border',
        'verified' => 'bg-semantic-verified-tint text-semantic-verified-ink border border-semantic-verified/30',
        'aman' => 'bg-semantic-verified-tint text-semantic-verified-ink border border-semantic-verified/30',
        'citizen' => 'bg-semantic-citizen-tint text-semantic-citizen border border-semantic-citizen/30',
        'resolved' => 'bg-bg-subtle text-text-secondary border border-border-hairline',
        'neutral' => 'bg-bg-subtle text-text-secondary border border-border-hairline',
    ];

    $classes = 'inline-flex items-center gap-1 rounded-sm px-2 py-0.5 font-mono text-telemetry font-telemetry font-medium leading-4 '.($styles[$variant] ?? $styles['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($showIcon)
        @if (in_array($variant, ['dekat-episenter', 'seismic'], true))
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="8" cy="8" r="2.2" fill="currentColor" />
                <circle cx="8" cy="8" r="5.5" />
            </svg>
        @elseif (in_array($variant, ['waspada-cuaca', 'nowcast'], true))
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M8 2.2 14 13H2L8 2.2Z" stroke-linejoin="round" />
                <path d="M8 6.3v3.2" stroke-linecap="round" />
                <circle cx="8" cy="11.3" r="0.6" fill="currentColor" stroke="none" />
            </svg>
        @elseif (in_array($variant, ['verified', 'aman'], true))
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <circle cx="8" cy="8" r="6" />
                <path d="m5.5 8.2 1.7 1.7 3.4-3.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        @elseif ($variant === 'pending')
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="8" cy="8" r="6" />
                <path d="M8 4.8V8l2.2 1.4" stroke-linecap="round" />
            </svg>
        @elseif ($variant === 'rejected')
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="8" cy="8" r="6" />
                <path d="m5.8 5.8 4.4 4.4m0-4.4-4.4 4.4" stroke-linecap="round" />
            </svg>
        @elseif ($variant === 'citizen')
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <rect x="2.5" y="2.5" width="11" height="11" rx="2" />
                <circle cx="8" cy="8" r="2" fill="currentColor" stroke="none" />
            </svg>
        @else
            <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="8" cy="8" r="6" />
                <path d="M8 7.2v3.6M8 5.2h.01" stroke-linecap="round" />
            </svg>
        @endif
    @endif
    <span>{{ $slot }}</span>
</span>
