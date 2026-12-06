@php
    $magStyle = \App\Support\TelemetryFormatter::magnitudeStyle((float) $earthquake->magnitude);
    $reportImpactUrl = route('reports.create', ['earthquake_id' => $earthquake->id]);
@endphp

<x-layout.public-shell :title="'Gempa M'.number_format((float) $earthquake->magnitude, 1, '.', '').' '.$earthquake->region.' | Siagatara'">
    <div class="w-full space-y-5 px-4 py-5 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('earthquakes.index') }}" class="text-label font-semibold text-brand-primary hover:underline">
                &larr; Kembali ke Arsip Gempa
            </a>

            <x-ui.button variant="danger" size="sm" href="{{ $reportImpactUrl }}">
                Laporkan Dampak Gempa Ini
            </x-ui.button>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-5">
                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline pb-3">
                        <x-ui.badge variant="seismic">Parameter Gempa BMKG</x-ui.badge>
                        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                            {{ $earthquake->source_type->label() }}
                        </span>
                    </div>

                    <div class="mt-4 flex items-start gap-4">
                        <div class="flex h-20 w-24 shrink-0 flex-col items-center justify-center rounded-sm {{ $magStyle['bgClass'] }}">
                            <span class="font-mono text-display font-telemetry leading-none">
                                {{ number_format((float) $earthquake->magnitude, 1, '.', '') }}
                            </span>
                            <span class="mt-1 font-mono text-telemetry">MAGNITUDO</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h1 class="text-headline font-semibold text-text-primary">
                                {{ $earthquake->region }}
                            </h1>
                            <p class="mt-1 font-mono text-telemetry font-telemetry text-text-secondary">
                                {{ \App\Support\TelemetryFormatter::formatWib($earthquake->occurred_at) }}
                            </p>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-3 rounded-sm border border-border-hairline bg-bg-subtle p-3.5">
                        <div>
                            <dt class="text-telemetry font-medium text-text-secondary">Kedalaman</dt>
                            <dd class="mt-0.5 font-mono text-label font-semibold font-telemetry text-text-primary">
                                {{ $earthquake->depth_km }} km
                            </dd>
                        </div>
                        <div>
                            <dt class="text-telemetry font-medium text-text-secondary">Koordinat</dt>
                            <dd class="mt-0.5 font-mono text-label font-semibold font-telemetry text-text-primary">
                                {{ \App\Support\TelemetryFormatter::formatCoordinates((float) $earthquake->latitude, (float) $earthquake->longitude) }}
                            </dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-telemetry font-medium text-text-secondary">Potensi Tsunami / Keterangan</dt>
                            <dd class="mt-0.5 text-label font-semibold text-text-primary">
                                {{ $earthquake->potential ?: 'Tidak ada keterangan potensi tsunami' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-telemetry font-medium text-text-secondary">Skala MMI Dirasakan</dt>
                            <dd class="mt-0.5 font-mono text-label font-semibold font-telemetry text-text-primary">
                                {{ $earthquake->felt_mmi ?: 'Tidak tercatat' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-telemetry font-medium text-text-secondary">Disinkronkan</dt>
                            <dd class="mt-0.5 font-mono text-telemetry font-telemetry text-text-primary">
                                {{ \App\Support\TelemetryFormatter::formatWib($earthquake->synced_at, 'd M, H:i') }}
                            </dd>
                        </div>
                    </dl>
                </x-ui.card>
            </div>

            <div class="lg:col-span-7">
                <x-maps.epicenter-mini-map :earthquake="$earthquake" />
            </div>
        </div>

        <section class="space-y-3 pt-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-headline font-semibold text-text-primary">
                    Laporan Warga Terverifikasi Terkait ({{ $verifiedReports->count() }})
                </h2>
                <x-ui.button variant="secondary" size="sm" href="{{ $reportImpactUrl }}">
                    Laporkan Dampak Gempa Ini
                </x-ui.button>
            </div>

            @forelse ($verifiedReports as $report)
                <x-report.report-card :report="$report" />
            @empty
                <x-ui.empty-state
                    title="Belum Ada Laporan Warga Terkait"
                    description="Belum ada laporan kondisi warga terverifikasi yang ditautkan ke kejadian gempa ini."
                >
                    <x-slot:action>
                        <x-ui.button variant="primary" size="sm" href="{{ $reportImpactUrl }}">
                            Laporkan Dampak Gempa Ini
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </section>
    </div>
</x-layout.public-shell>
