<x-layout.public-shell title="Kirim Laporan Kondisi | Siagatara">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
                <div>
                    <h1 class="text-headline font-semibold text-text-primary">Kirim Laporan Kondisi Warga</h1>
                    <p class="mt-1 text-body text-text-secondary">
                        Formulir pelaporan kondisi lapangan berbasis koordinat Pin Picker dan moderasi admin akan tersedia pada Sprint 3.
                    </p>
                </div>
                <x-ui.badge variant="citizen">Segera Hadir · Sprint 3</x-ui.badge>
            </div>

            @if (request()->filled('earthquake_id'))
                <div class="mt-4 rounded-sm border border-semantic-seismic/30 bg-semantic-seismic-tint p-3.5 text-body text-text-primary">
                    <p class="font-semibold text-semantic-seismic-ink">Konteks Gempa Terkait Diteruskan</p>
                    <p class="mt-1 text-label text-text-secondary">
                        Laporan ini akan ditautkan ke Gempa ID <span class="font-mono font-telemetry font-semibold text-text-primary">#{{ request()->query('earthquake_id') }}</span> setelah modul pelaporan Sprint 3 aktif.
                    </p>
                </div>
            @endif

            <div class="mt-5 flex flex-wrap gap-3">
                <x-ui.button variant="secondary" href="{{ route('reports.index') }}">
                    Lihat Laporan Terverifikasi
                </x-ui.button>
                <x-ui.button variant="secondary" href="{{ route('home') }}">
                    Kembali ke Beranda
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layout.public-shell>
