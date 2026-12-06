<x-layout.public-shell title="Wilayah Pantauan | Siagatara">
    <div class="mx-auto max-w-[1280px] space-y-6 px-4 py-6 sm:px-6">
        <x-watched.quota-header
            :count="$locationCount"
            :max="$maxQuota"
            :latest-earthquake="$latestEarthquake"
            :near-epicenter-count="$nearEpicenterCount"
            :nowcast-alert-count="$nowcastAlertCount"
        />

        @if (session('status'))
            <x-ui.alert variant="success">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        @if (session('warning'))
            <x-ui.alert variant="warning">
                {{ session('warning') }}
            </x-ui.alert>
        @endif

        @if ($prefillAdm4 !== '' && $locationCount < $maxQuota)
            <div class="rounded-sm border border-brand-primary/30 bg-brand-primary-tint p-4 text-body text-text-primary">
                <p class="font-semibold text-brand-primary">Konteks Wilayah Diteruskan dari Prakiraan Cuaca</p>
                <p class="mt-1 text-label text-text-secondary">
                    Kode wilayah <span class="font-mono font-telemetry font-semibold text-text-primary">{{ $prefillAdm4 }}</span>
                    @if ($prefillLocation)
                        ({{ $prefillLocation['village'] }}, {{ $prefillLocation['district'] }}, {{ $prefillLocation['regency'] }}, {{ $prefillLocation['province'] }})
                    @endif
                    siap ditambahkan ke daftar pantauan Anda di formulir bawah.
                </p>
            </div>
        @endif

        @if (count($items) === 0)
            <x-ui.empty-state
                title="Belum ada wilayah pantauan"
                description="Tambahkan hingga 5 kelurahan atau desa pilihan Anda untuk memantau cuaca terkini, jarak episenter gempa, dan nowcast BMKG secara otomatis."
            />
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-watched.watched-location-card :item="$item" />
                @endforeach
            </div>
        @endif

        <x-watched.add-location-form
            :location-count="$locationCount"
            :max-quota="$maxQuota"
            :prefill-adm4="$prefillAdm4"
            :prefill-location="$prefillLocation"
        />
    </div>
</x-layout.public-shell>
