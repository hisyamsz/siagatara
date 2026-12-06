<x-layout.public-shell title="Kirim Laporan Kondisi Warga | Siagatara">
    <div class="mx-auto max-w-[1280px] space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Kirim Laporan Kondisi Warga</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Laporkan dampak gempa, banjir, atau cuaca ekstrem di sekitar Anda dengan menandai koordinat lokasi pada peta.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 rounded-sm border border-border-hairline bg-bg-surface px-3 py-1.5 font-mono text-label font-telemetry font-semibold text-text-primary">
                    <span class="h-2 w-2 rounded-full {{ $remainingQuota > 0 ? 'bg-semantic-verified' : 'bg-semantic-seismic' }}"></span>
                    <span>Kuota Laporan: {{ $remainingQuota }} / {{ $maxQuota }} per Jam</span>
                </span>
                <x-ui.button variant="secondary" href="{{ route('my-reports.index') }}">
                    Laporan Saya
                </x-ui.button>
            </div>
        </div>

        @if ($preselectedEarthquake)
            <x-ui.alert variant="info">
                <p class="font-semibold">Tautan Gempa BMKG Terpilih</p>
                <p class="mt-0.5 text-label text-text-secondary">
                    Menautkan ke gempa <span class="font-mono font-telemetry font-semibold text-text-primary">M {{ number_format($preselectedEarthquake->magnitude, 1) }}</span>
                    ({{ $preselectedEarthquake->region }}). Silakan klik lokasi dampak Anda di daratan pada peta—koordinat episenter hanya ditampilkan sebagai acuan.
                </p>
            </x-ui.alert>
        @endif

        <x-report.report-form
            :action="route('reports.store')"
            method="POST"
            :categories="$categories"
            :severities="$severities"
            :recent-earthquakes="$recentEarthquakes"
            :active-alerts="$activeAlerts"
            :preselected-earthquake="$preselectedEarthquake"
            :default-center="$defaultCenter"
            submit-label="Kirim Laporan Kondisi"
            :cancel-url="route('my-reports.index')"
        />
    </div>
</x-layout.public-shell>
