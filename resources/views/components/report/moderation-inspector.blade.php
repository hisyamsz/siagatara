@props([
    'report',
])

@php
    use App\Enums\ReportStatus;
    use App\Support\TelemetryFormatter;

    $miniMapConfig = [
        'lat' => $report->latitude,
        'lng' => $report->longitude,
        'label' => $report->location_name,
    ];
@endphp

<x-ui.card class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
        <div>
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
            <h2 class="mt-2 text-title font-semibold text-text-primary">
                {{ $report->location_name }}
            </h2>
            <p class="mt-0.5 text-label text-text-secondary">
                Pelapor: <span class="font-semibold text-text-primary">{{ $report->user?->name ?? 'Warga' }}</span>
                (<span class="font-mono text-telemetry font-telemetry">{{ $report->user?->email }}</span>)
                · Dikirim <span class="font-mono text-telemetry font-telemetry">{{ TelemetryFormatter::formatWib($report->created_at) }}</span>
            </p>
        </div>

        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
            ID #{{ $report->id }}
        </span>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-7">
            <div>
                <h3 class="text-label font-semibold text-text-primary">Deskripsi Kondisi Lapangan</h3>
                <p class="mt-1 whitespace-pre-line text-body text-text-secondary">{{ $report->description }}</p>
            </div>

            <dl class="space-y-2 rounded-sm border border-border-hairline bg-bg-subtle/60 p-3.5 text-label">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-text-secondary">Koordinat Titik</dt>
                    <dd class="font-mono font-telemetry font-semibold text-text-primary">
                        {{ number_format((float) $report->latitude, 6) }}, {{ number_format((float) $report->longitude, 6) }}
                    </dd>
                </div>

                @if ($report->earthquake)
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Tautan Gempa BMKG</dt>
                        <dd class="text-right font-semibold text-brand-primary">
                            <span class="font-mono font-telemetry">M {{ number_format($report->earthquake->magnitude, 1) }}</span> · {{ $report->earthquake->region }}
                        </dd>
                    </div>
                @elseif ($report->weatherAlert)
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-text-secondary">Tautan Nowcast BMKG</dt>
                        <dd class="text-right font-semibold text-text-primary">
                            {{ $report->weatherAlert->province }} · {{ $report->weatherAlert->title }}
                        </dd>
                    </div>
                @endif

                @if ($report->verified_at)
                    <div class="flex items-center justify-between gap-2 border-t border-border-hairline pt-2">
                        <dt class="text-text-secondary">Jejak Audit Terakhir</dt>
                        <dd class="text-right text-telemetry text-text-secondary">
                            <span class="font-semibold text-text-primary">{{ $report->verifier?->name ?? 'Admin' }}</span>
                            · <span class="font-mono font-telemetry">{{ TelemetryFormatter::formatWib($report->verified_at) }}</span>
                        </dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="xl:col-span-5">
            <div
                data-report-mini-map='@json($miniMapConfig)'
                class="siagatara-map h-56 w-full rounded-md border border-border-hairline bg-bg-subtle"
            ></div>
        </div>
    </div>

    @if (in_array($report->status, [ReportStatus::Pending, ReportStatus::Verified], true))
        <form
            method="POST"
            action="{{ route('admin.reports.moderate', $report) }}"
            class="space-y-4 border-t border-border-hairline pt-4"
        >
            @csrf
            @method('PATCH')

            <div>
                <label for="admin-note" class="mb-1 block text-label font-semibold text-text-primary">
                    Catatan Moderator
                    <span class="font-normal text-text-secondary">
                        ({{ $report->status === ReportStatus::Pending ? 'Wajib diisi jika menolak laporan' : 'Opsional untuk catatan penyelesaian' }})
                    </span>
                </label>
                <x-ui.input
                    type="textarea"
                    id="admin-note"
                    name="admin_note"
                    rows="3"
                    maxlength="1000"
                    placeholder="Tulis alasan penolakan atau catatan verifikasi/penyelesaian..."
                >{{ old('admin_note', $report->admin_note) }}</x-ui.input>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2.5">
                @if ($report->status === ReportStatus::Pending)
                    <x-ui.button type="submit" name="status" value="{{ ReportStatus::Rejected->value }}" variant="danger">
                        Tolak
                    </x-ui.button>
                    <x-ui.button type="submit" name="status" value="{{ ReportStatus::Verified->value }}" variant="verified">
                        Verifikasi
                    </x-ui.button>
                @elseif ($report->status === ReportStatus::Verified)
                    <x-ui.button type="submit" name="status" value="{{ ReportStatus::Resolved->value }}" variant="primary">
                        Tandai Selesai
                    </x-ui.button>
                @endif
            </div>
        </form>
    @else
        <div class="rounded-sm border border-border-hairline bg-bg-subtle px-4 py-3 text-label text-text-secondary">
            <span class="font-semibold text-text-primary">Laporan Final ({{ $report->status->label() }}).</span>
            @if ($report->admin_note)
                Catatan moderator: {{ $report->admin_note }}
            @endif
        </div>
    @endif
</x-ui.card>
