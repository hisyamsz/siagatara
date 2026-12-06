@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-sm font-semibold transition-colors duration-150 ease-[var(--ease-siagatara)] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary/40 disabled:opacity-50 disabled:pointer-events-none whitespace-nowrap';

    $sizes = [
        'sm' => 'h-8 px-3 text-label',
        'md' => 'h-9 px-4 text-label',
    ];

    $variants = [
        'primary' => 'bg-brand-primary text-text-on-dark border border-brand-primary hover:bg-shell-dark-elevated hover:border-shell-dark-elevated',
        'danger' => 'bg-semantic-seismic text-bg-surface border border-semantic-seismic hover:bg-semantic-seismic-ink hover:border-semantic-seismic-ink',
        'secondary' => 'bg-bg-surface text-text-primary border border-border-strong hover:bg-bg-subtle',
        'verified' => 'bg-semantic-verified text-bg-surface border border-semantic-verified hover:bg-semantic-verified-ink hover:border-semantic-verified-ink',
        'subtle' => 'bg-bg-subtle text-text-primary border border-border-hairline hover:border-border-strong',
        'tint' => 'bg-brand-primary-tint text-brand-primary border border-brand-primary/30 hover:bg-brand-primary hover:text-text-on-dark',
        'muted' => 'bg-bg-subtle text-text-secondary border border-border-hairline hover:border-border-strong hover:text-text-primary',
    ];

    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
