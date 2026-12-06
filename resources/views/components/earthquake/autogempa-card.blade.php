@props([
    'earthquake' => null,
])

@if ($earthquake)
    @php
        $magStyle = \App\Support\TelemetryFormatter::magnitudeStyle((float) $earthquake->magnitude);
    @endphp

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-border-hairline bg-bg-subtle px-4 py-2.5">
            <span class="text-label font-semibold text-text-primary">Gempa Bumi Terbaru (BMKG)</span>
            <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                {{ \App\Support\TelemetryFormatter::formatWib($earthquake->occurred_at, 'd M, H:i') }}
            </span>
        </div>

        <div class="p-4">
            <div class="flex items-start gap-3.5">
                <div class="flex h-[76px] w-[76px] shrink-0 flex-col items-center justify-center rounded-sm {{ $magStyle['bgClass'] }}">
                    <span class="font-mono text-display font-telemetry leading-none">
                        {{ number_format((float) $earthquake->magnitude, 1, '.', '') }}
                    </span>
                    <span class="mt-1 font-mono text-telemetry">MAGNITUDO</span>
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-title font-semibold text-text-primary">
                        {{ $earthquake->region }}
                    </h2>

                    @if ($earthquake->potential)
                        <p class="mt-1.5 text-label font-semibold text-text-primary">
                            {{ $earthquake->potential }}
                        </p>
                    @endif

                    @if ($earthquake->felt_mmi)
                        <p class="mt-1 text-label font-normal text-text-secondary">
                            Dirasakan: <span class="font-mono text-telemetry text-text-primary">{{ $earthquake->felt_mmi }}</span>
                        </p>
                    @endif
                </div>
            </div>

            <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2">
                <x-ui.button variant="primary" size="sm" href="{{ route('earthquakes.show', $earthquake) }}">
                    Lihat Detail Gempa
                </x-ui.button>
                <a href="{{ route('earthquakes.index') }}" class="text-label font-semibold text-brand-primary hover:underline">
                    Semua Gempa &rarr;
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-2 border-t border-border-hairline bg-bg-subtle px-4 py-2.5">
            <div>
                <p class="font-mono text-telemetry font-medium text-text-secondary">KEDALAMAN</p>
                <p class="font-mono text-label font-semibold font-telemetry text-text-primary">
                    {{ $earthquake->depth_km ? $earthquake->depth_km.' km' : '-' }}
                </p>
            </div>
            <div>
                <p class="font-mono text-telemetry font-medium text-text-secondary">KOORDINAT</p>
                <p class="font-mono text-label font-semibold font-telemetry text-text-primary">
                    {{ \App\Support\TelemetryFormatter::formatCoordinates((float) $earthquake->latitude, (float) $earthquake->longitude) }}
                </p>
            </div>
        </div>
    </x-ui.card>
@else
    <x-ui.empty-state
        title="Belum Ada Data Gempa Tersimpan"
        description="Data gempa BMKG akan muncul di sini setelah sinkronisasi pertama berhasil."
    >
        <x-slot:action>
            <x-ui.button variant="secondary" size="sm" href="{{ route('earthquakes.index') }}">
                Buka Arsip Gempa
            </x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
@endif
