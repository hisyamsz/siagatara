@props([
    'filters' => [],
    'sources' => [],
])

<x-ui.card padding="p-4">
    <form method="GET" action="{{ route('earthquakes.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-3">
            <label for="min_magnitude" class="mb-1 block text-label font-semibold text-text-primary">Magnitudo Minimum</label>
            <x-ui.input type="select" id="min_magnitude" name="min_magnitude">
                <option value="">Semua Magnitudo</option>
                @foreach ([3.0, 4.0, 4.5, 5.0, 6.0] as $mag)
                    <option value="{{ number_format($mag, 1, '.', '') }}" @selected((string) ($filters['min_magnitude'] ?? '') === number_format($mag, 1, '.', '') || (float) ($filters['min_magnitude'] ?? -1) === $mag)>
                        &ge; M {{ number_format($mag, 1, '.', '') }}
                    </option>
                @endforeach
            </x-ui.input>
        </div>

        <div class="lg:col-span-3">
            <label for="source_type" class="mb-1 block text-label font-semibold text-text-primary">Sumber Umpan BMKG</label>
            <x-ui.input type="select" id="source_type" name="source_type">
                <option value="">Semua Sumber</option>
                @foreach ($sources as $source)
                    <option value="{{ $source->value }}" @selected(($filters['source_type'] ?? '') === $source->value)>
                        {{ $source->label() }}
                    </option>
                @endforeach
            </x-ui.input>
        </div>

        <div class="lg:col-span-4">
            <label for="search" class="mb-1 block text-label font-semibold text-text-primary">Cari Wilayah</label>
            <x-ui.input
                type="text"
                id="search"
                name="search"
                :value="$filters['search'] ?? ''"
                placeholder="Contoh: Maluku, Jawa Barat, Sulawesi..."
            />
        </div>

        <div class="flex items-end gap-2 lg:col-span-2">
            <x-ui.button type="submit" variant="primary" class="flex-1">
                Terapkan
            </x-ui.button>
            @if (!empty($filters['min_magnitude']) || !empty($filters['source_type']) || !empty($filters['search']))
                <x-ui.button variant="secondary" href="{{ route('earthquakes.index') }}">
                    Reset
                </x-ui.button>
            @endif
        </div>
    </form>
</x-ui.card>
