@props([
    'title' => 'Belum ada data',
    'description' => 'Data belum tersedia saat ini.',
])

<div {{ $attributes->merge(['class' => 'rounded-md border border-border-hairline bg-bg-surface p-6 text-center']) }}>
    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-sm border border-border-hairline bg-bg-subtle text-text-secondary">
        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="10" cy="10" r="7.5" />
            <path d="M10 6.5v4.2M10 13.5h.01" stroke-linecap="round" />
        </svg>
    </div>
    <h3 class="text-title font-semibold text-text-primary">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-md text-body text-text-secondary">{{ $description }}</p>
    @if (isset($action))
        <div class="mt-4 flex justify-center">
            {{ $action }}
        </div>
    @endif
</div>
