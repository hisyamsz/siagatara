<x-layout.public-shell title="Wilayah Pantauan | Siagatara">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
                <div>
                    <h1 class="text-headline font-semibold text-text-primary">Wilayah Pantauan Pribadi</h1>
                    <p class="mt-1 text-body text-text-secondary">
                        Pantau hingga 5 kelurahan/desa pilihan Anda dengan indikator kedekatan episenter gempa dan peringatan dini cuaca otomatis.
                    </p>
                </div>
                <x-ui.badge variant="nowcast">Segera Hadir · Sprint 3</x-ui.badge>
            </div>

            @if (request()->filled('adm4'))
                <div class="mt-4 rounded-sm border border-brand-primary/30 bg-brand-primary-tint p-3.5 text-body text-text-primary">
                    <p class="font-semibold text-brand-primary">Konteks Wilayah Diteruskan</p>
                    <p class="mt-1 text-label text-text-secondary">
                        Kode wilayah <span class="font-mono font-telemetry font-semibold text-text-primary">{{ request()->query('adm4') }}</span> siap disimpan ke daftar pantauan Anda pada pembaruan Sprint 3.
                    </p>
                </div>
            @endif

            <div class="mt-5 flex flex-wrap gap-3">
                <x-ui.button variant="primary" href="{{ route('weather.index', request()->only('adm4')) }}">
                    Lihat Prakiraan Cuaca
                </x-ui.button>
                <x-ui.button variant="secondary" href="{{ route('home') }}">
                    Kembali ke Beranda
                </x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layout.public-shell>
