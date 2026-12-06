@props([
    'report',
])

@php
    use App\Enums\ReportStatus;
    use App\Support\TelemetryFormatter;
@endphp

<x-ui.card class="space-y-3">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge :variant="$report->status->value">
                {{ $report->status->label() }}
            </x-ui.badge>
            <x-ui.badge variant="citizen">
                {{ $report->category->label() }}
            </x-ui.badge>
            <x-ui.badge :variant="$report->severity->badgeVariant()">
                Dampak {{ $report->severity->label() }}
            </x-ui.badge>
        </div>

        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
            Dikirim {{ TelemetryFormatter::formatWib($report->created_at) }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="space-y-2 lg:col-span-8">
            <h2 class="text-title font-semibold text-text-primary">{{ $report->location_name }}</h2>
            <p class="text-body text-text-secondary">{{ $report->description }}</p>

            @if ($report->earthquake)
                <p class="text-label text-text-secondary">
                    Tertaut Gempa BMKG:
                    <a href="{{ route('earthquakes.show', $report->earthquake) }}" class="font-semibold text-brand-primary hover:underline">
                        <span class="font-mono font-telemetry">M {{ number_format($report->earthquake->magnitude, 1) }}</span> · {{ $report->earthquake->region }}
                    </a>
                </p>
            @elseif ($report->weatherAlert)
                <p class="text-label text-text-secondary">
                    Tertaut Nowcast BMKG:
                    <span class="font-semibold text-text-primary">{{ $report->weatherAlert->province }} · {{ $report->weatherAlert->title }}</span>
                </p>
            @endif
        </div>

        <div class="space-y-1.5 rounded-sm border border-border-hairline bg-bg-subtle/60 p-3 text-label lg:col-span-4">
            <div class="flex items-center justify-between gap-2">
                <span class="text-text-secondary">Koordinat</span>
                <span class="font-mono text-telemetry font-telemetry font-semibold text-text-primary">
                    {{ number_format((float) $report->latitude, 5) }}, {{ number_format((float) $report->longitude, 5) }}
                </span>
            </div>
            @if ($report->verified_at)
                <div class="flex items-center justify-between gap-2">
                    <span class="text-text-secondary">Dimoderasi</span>
                    <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                        {{ TelemetryFormatter::formatWib($report->verified_at) }}
                    </span>
                </div>
            @endif
        </div>
    </div>

    @if ($report->admin_note)
        <div class="rounded-sm border border-border-hairline bg-bg-subtle px-3.5 py-2.5 text-label">
            <span class="font-semibold text-text-primary">Catatan Moderator:</span>
            <span class="text-text-secondary">{{ $report->admin_note }}</span>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-border-hairline pt-3">
        @if ($report->status === ReportStatus::Pending)
            <span class="text-label text-text-secondary">
                Dapat diubah atau dihapus sebelum dimoderasi.
            </span>
            <div class="flex items-center gap-2">
                <x-ui.button variant="secondary" size="sm" href="{{ route('my-reports.edit', $report) }}">
                    Edit
                </x-ui.button>
                <form
                    method="POST"
                    action="{{ route('my-reports.destroy', $report) }}"
                    onsubmit="return confirm('Hapus laporan kondisi ini?');"
                >
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="muted" size="sm">
                        Hapus
                    </x-ui.button>
                </form>
            </div>
        @else
            <span class="inline-flex items-center gap-1.5 text-label text-text-secondary">
                <svg class="h-3.5 w-3.5 text-text-secondary" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <rect x="3.5" y="7" width="9" height="6.5" rx="1.2" />
                    <path d="M5.5 7V5a2.5 2.5 0 0 1 5 0v2" stroke-linecap="round" />
                </svg>
                <span>Terkunci · Sudah Dimoderasi</span>
            </span>
        @endif
    </div>
</x-ui.card>
