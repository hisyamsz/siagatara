@props([
    'padding' => 'p-4 sm:p-5',
    'tone' => 'surface',
])

@php
    $tones = [
        'surface' => 'bg-bg-surface border-border-hairline text-text-primary',
        'subtle' => 'bg-bg-subtle border-border-hairline text-text-primary',
        'dark' => 'bg-shell-dark border-border-dark text-text-on-dark',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-md border '.($tones[$tone] ?? $tones['surface']).' '.$padding]) }}>
    {{ $slot }}
</div>
