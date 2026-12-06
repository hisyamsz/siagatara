@props([
    'count' => 0,
    'max' => 5,
    'latestEarthquake' => null,
    'nearEpicenterCount' => 0,
    'nowcastAlertCount' => 0,
])

@php
    $isFull = $count >= $max;
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-headline font-semibold text-text-primary">Wilayah Pantauan Pribadi</h1>
            <p class="mt-1 text-body text-text-secondary">
                Pantau kondisi cuaca, kedekatan episenter gempa (&lt; 150 km), dan peringatan dini cuaca lokal untuk wilayah pilihan Anda.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center gap-1.5 rounded-sm border border-border-hairline bg-bg-surface px-3 py-1.5 font-mono text-label font-telemetry font-semibold text-text-primary">
                <span class="h-2 w-2 rounded-full {{ $isFull ? 'bg-semantic-nowcast' : 'bg-semantic-verified' }}"></span>
                <span>{{ $count }} / {{ $max }} Lokasi</span>
            </span>

            @if ($isFull)
                <x-ui.button variant="subtle" size="md" href="#tambah-wilayah">
                    Kuota Penuh (5 / 5)
                </x-ui.button>
            @else
                <x-ui.button variant="primary" size="md" href="#tambah-wilayah" data-scroll-add-watched>
                    + Tambah Wilayah Pantauan
                </x-ui.button>
            @endif
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-sm border border-border-hairline bg-bg-surface px-4 py-3 text-label">
        <div class="flex flex-wrap items-center gap-2 text-text-secondary">
            <span class="font-semibold text-text-primary">Pemeriksaan Otomatis Aktif:</span>
            @if ($latestEarthquake)
                <span>
                    Gempa acuan
                    <span class="font-mono font-telemetry font-semibold text-text-primary">M {{ number_format($latestEarthquake->magnitude, 1) }}</span>
                    ({{ $latestEarthquake->region }})
                </span>
            @else
                <span>Menunggu data gempa acuan BMKG</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($nearEpicenterCount > 0)
                <x-ui.badge variant="dekat-episenter">{{ $nearEpicenterCount }} Dekat Episenter (&lt; 150 km)</x-ui.badge>
            @endif
            @if ($nowcastAlertCount > 0)
                <x-ui.badge variant="waspada-cuaca">{{ $nowcastAlertCount }} Waspada Cuaca</x-ui.badge>
            @endif
            @if ($nearEpicenterCount === 0 && $nowcastAlertCount === 0)
                <x-ui.badge variant="aman">Tidak Ada Peringatan Lokal Aktif</x-ui.badge>
            @endif
        </div>
    </div>
</div>
