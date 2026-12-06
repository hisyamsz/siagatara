<x-layout.public-shell title="Arsip Gempa Bumi BMKG | Siagatara">
    <div class="w-full space-y-5 px-4 py-5 sm:px-6">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Arsip Gempa Bumi BMKG</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Riwayat gempa bumi Indonesia dari umpan M&ge;5.0 terkini, gempa dirasakan, dan gempa sorotan BMKG.
                </p>
            </div>
            <span class="font-mono text-telemetry font-telemetry text-text-secondary">
                Menampilkan {{ $earthquakes->total() }} kejadian tercatat
            </span>
        </div>

        <x-earthquake.filter-bar :filters="$filters" :sources="$sources" />

        <div class="space-y-3">
            @forelse ($earthquakes as $earthquake)
                <x-earthquake.earthquake-row :earthquake="$earthquake" />
            @empty
                <x-ui.empty-state
                    title="Tidak Ada Gempa yang Cocok"
                    description="Tidak ada catatan gempa bumi yang sesuai dengan kriteria filter Anda. Coba ubah magnitudo minimum atau kata kunci wilayah."
                >
                    <x-slot:action>
                        <x-ui.button variant="secondary" size="sm" href="{{ route('earthquakes.index') }}">
                            Reset Filter Arsip
                        </x-ui.button>
                    </x-slot:action>
                </x-ui.empty-state>
            @endforelse
        </div>

        @if ($earthquakes->hasPages())
            <div class="pt-2">
                {{ $earthquakes->links() }}
            </div>
        @endif
    </div>
</x-layout.public-shell>
