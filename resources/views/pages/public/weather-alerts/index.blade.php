@php
    $statusTabs = [
        'active' => 'Aktif',
        'all' => 'Semua',
        'inactive' => 'Arsip',
    ];
@endphp

<x-layout.public-shell title="Peringatan Dini Cuaca (Nowcast) BMKG | Siagatara">
    <div class="w-full space-y-5 px-4 py-5 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Peringatan Dini Cuaca (Nowcast)</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Informasi peringatan dini cuaca ekstrem jangka pendek per provinsi dari BMKG.
                </p>
            </div>
            <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                {{ $alerts->total() }} peringatan ditampilkan
            </span>
        </div>

        <x-ui.card padding="p-4">
            <form method="GET" action="{{ route('weather-alerts.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1.5">
                    <span class="block text-label font-semibold text-text-primary">Status Peringatan</span>
                    <div class="inline-flex rounded-sm border border-border-hairline bg-bg-subtle p-0.5">
                        @foreach ($statusTabs as $value => $label)
                            <a
                                href="{{ route('weather-alerts.index', array_filter(['status' => $value, 'province' => $selectedProvince ?: null])) }}"
                                class="rounded-sm px-3 py-1.5 text-label font-semibold transition-colors {{ $activeStatus === $value ? 'bg-brand-primary text-text-on-dark' : 'text-text-secondary hover:text-text-primary' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                </div>

                <div class="flex flex-1 flex-wrap items-end gap-2 sm:max-w-md">
                    <div class="min-w-[200px] flex-1">
                        <label for="province" class="mb-1 block text-label font-semibold text-text-primary">Filter Provinsi</label>
                        <x-ui.input type="select" id="province" name="province">
                            <option value="">Semua Provinsi</option>
                            @foreach ($provinces as $province)
                                <option value="{{ $province }}" @selected($selectedProvince === $province)>
                                    {{ $province }}
                                </option>
                            @endforeach
                        </x-ui.input>
                    </div>

                    <x-ui.button type="submit" variant="primary">Terapkan</x-ui.button>
                    @if ($selectedProvince !== '' || $activeStatus !== 'active')
                        <x-ui.button variant="secondary" href="{{ route('weather-alerts.index') }}">Reset</x-ui.button>
                    @endif
                </div>
            </form>
        </x-ui.card>

        <div class="space-y-3">
            @forelse ($alerts as $alert)
                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline pb-3">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($alert->is_active)
                                <x-ui.badge variant="waspada-cuaca">Waspada Cuaca</x-ui.badge>
                            @else
                                <x-ui.badge variant="resolved">Arsip Selesai</x-ui.badge>
                            @endif

                            @if ($alert->province)
                                <span class="rounded-sm border border-border-hairline bg-bg-subtle px-2 py-0.5 text-label font-semibold text-text-primary">
                                    {{ $alert->province }}
                                </span>
                            @endif
                        </div>

                        <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                            {{ \App\Support\TelemetryFormatter::formatWib($alert->published_at) }}
                        </span>
                    </div>

                    <h2 class="mt-3 text-title font-semibold text-text-primary">
                        {{ $alert->title }}
                    </h2>

                    <p class="mt-1.5 text-body text-text-secondary">
                        {{ $alert->description }}
                    </p>

                    @if ($alert->source_url)
                        <div class="mt-3 pt-2 border-t border-border-hairline">
                            <a
                                href="{{ $alert->source_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-label font-semibold text-brand-primary hover:underline"
                            >
                                <span>Baca Buletin Resmi BMKG</span>
                                <span aria-hidden="true">&nearr;</span>
                            </a>
                        </div>
                    @endif
                </x-ui.card>
            @empty
                @if ($activeStatus === 'active' && $selectedProvince === '')
                    <x-ui.empty-state
                        title="Tidak Ada Peringatan Dini Aktif"
                        description="Saat ini kondisi cuaca terpantau kondusif tanpa peringatan dini nowcast aktif dari BMKG."
                    >
                        <x-slot:action>
                            <x-ui.button variant="secondary" size="sm" href="{{ route('weather-alerts.index', ['status' => 'all']) }}">
                                Lihat Arsip Peringatan
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state
                        title="Tidak Ada Peringatan yang Cocok"
                        description="Tidak ditemukan catatan peringatan dini cuaca untuk filter yang dipilih."
                    >
                        <x-slot:action>
                            <x-ui.button variant="secondary" size="sm" href="{{ route('weather-alerts.index') }}">
                                Tampilkan Peringatan Aktif
                            </x-ui.button>
                        </x-slot:action>
                    </x-ui.empty-state>
                @endif
            @endforelse
        </div>

        @if ($alerts->hasPages())
            <div class="pt-2">
                {{ $alerts->links() }}
            </div>
        @endif
    </div>
</x-layout.public-shell>
