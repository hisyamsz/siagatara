@props([
    'type' => 'text',
    'invalid' => false,
])

@php
    $base = 'w-full rounded-sm border bg-bg-surface px-3 text-label text-text-primary placeholder:text-text-secondary/70 transition-shadow duration-150 focus:outline-none focus:border-brand-primary focus:ring-0 focus:shadow-[var(--shadow-input-focus)]';
    $sizing = $type === 'textarea' ? 'py-2' : 'h-9 py-1.5';
    $border = $invalid ? 'border-semantic-seismic' : 'border-border-strong';
@endphp

@if ($type === 'select')
    <select {{ $attributes->merge(['class' => $base.' '.$sizing.' '.$border]) }}>
        {{ $slot }}
    </select>
@elseif ($type === 'textarea')
    <textarea {{ $attributes->merge(['class' => $base.' '.$sizing.' '.$border]) }}>{{ $slot }}</textarea>
@else
    <input type="{{ $type }}" {{ $attributes->merge(['class' => $base.' '.$sizing.' '.$border]) }} />
@endif
