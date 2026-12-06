@props([
    'report',
    'activeStatus',
    'selected' => false,
])

@php
    use App\Support\TelemetryFormatter;
@endphp

<a
    href="{{ route('admin.reports.index', ['status' => $activeStatus->value, 'report' => $report->id]) }}"
    class="block rounded-sm border p-3.5 transition-colors {{ $selected ? 'border-brand-primary bg-brand-primary-tint/50' : 'border-border-hairline bg-bg-surface hover:bg-bg-subtle' }}"
>
    <div class="flex items-start justify-between gap-2">
        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
            #{{ $report->id }} · {{ TelemetryFormatter::formatWib($report->created_at, 'd M H:i') }}
        </span>
        <x-ui.badge variant="citizen">
            {{ $report->category->label() }}
        </x-ui.badge>
    </div>

    <h3 class="mt-2 truncate text-label font-semibold text-text-primary">
        {{ $report->location_name }}
    </h3>

    <p class="mt-1 line-clamp-2 text-label text-text-secondary">
        {{ $report->description }}
    </p>

    <div class="mt-2.5 flex items-center justify-between gap-2 border-t border-border-hairline pt-2 text-telemetry">
        <span class="truncate text-text-secondary">
            Oleh {{ $report->user?->name ?? 'Warga' }}
        </span>
        <x-ui.badge :variant="$report->severity->badgeVariant()">
            {{ $report->severity->label() }}
        </x-ui.badge>
    </div>
</a>
