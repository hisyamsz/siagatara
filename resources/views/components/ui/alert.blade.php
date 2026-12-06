@props([
    'variant' => 'info',
])

@php
    $styles = [
        'success' => 'border-semantic-verified/30 bg-semantic-verified-tint text-semantic-verified-ink',
        'warning' => 'border-semantic-nowcast-border bg-semantic-nowcast-bg text-semantic-nowcast-ink',
        'danger' => 'border-semantic-seismic/30 bg-semantic-seismic-tint text-semantic-seismic-ink',
        'info' => 'border-brand-primary/30 bg-brand-primary-tint text-brand-primary',
    ];

    $classes = 'rounded-sm border px-4 py-3 text-body '.($styles[$variant] ?? $styles['info']);
@endphp

<div {{ $attributes->merge(['class' => $classes, 'role' => 'alert']) }}>
    {{ $slot }}
</div>
