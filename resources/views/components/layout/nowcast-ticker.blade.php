@props([
    'latestAlert' => null,
    'activeProvincesCount' => 0,
])

@if ($latestAlert)
    <div class="w-full border-b border-semantic-nowcast-border bg-semantic-nowcast-bg text-semantic-nowcast-ink">
        <div class="mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-2 px-4 py-2.5 sm:px-6">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="inline-flex shrink-0 items-center gap-1 rounded-sm border border-semantic-nowcast-border bg-semantic-nowcast text-white px-2 py-0.5 font-mono text-telemetry font-medium">
                    <svg class="h-3 w-3 shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="M8 2.2 14 13H2L8 2.2Z" stroke-linejoin="round" />
                        <path d="M8 6.3v3.2" stroke-linecap="round" />
                        <circle cx="8" cy="11.3" r="0.6" fill="currentColor" stroke="none" />
                    </svg>
                    <span>NOWCAST AKTIF</span>
                </span>
                <p class="truncate text-label font-semibold">
                    {{ $latestAlert->province ? $latestAlert->province.': ' : '' }}{{ $latestAlert->title }}
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-3 font-mono text-telemetry">
                @if ($latestAlert->published_at)
                    <span>{{ \App\Support\TelemetryFormatter::formatWib($latestAlert->published_at, 'd M H:i') }}</span>
                @endif
                <span>{{ $activeProvincesCount }} provinsi aktif</span>
                <a href="{{ route('weather-alerts.index') }}" class="font-sans text-label font-semibold underline underline-offset-2 hover:text-text-primary">
                    Lihat Peringatan
                </a>
            </div>
        </div>
    </div>
@endif
