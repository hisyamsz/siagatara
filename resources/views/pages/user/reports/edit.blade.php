<x-layout.public-shell title="Edit Laporan Kondisi | Siagatara">
    <div class="mx-auto max-w-[1280px] space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Edit Laporan Kondisi</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Perbarui detail atau titik koordinat laporan selama status masih <span class="font-semibold text-text-primary">Menunggu Verifikasi</span>.
                </p>
            </div>

            <x-ui.button variant="secondary" href="{{ route('my-reports.index') }}">
                Kembali ke Laporan Saya
            </x-ui.button>
        </div>

        <x-report.report-form
            :action="route('my-reports.update', $report)"
            method="PUT"
            :report="$report"
            :categories="$categories"
            :severities="$severities"
            :recent-earthquakes="$recentEarthquakes"
            :active-alerts="$activeAlerts"
            :default-center="$defaultCenter"
            submit-label="Simpan Perubahan"
            submit-variant="primary"
            :cancel-url="route('my-reports.index')"
        />
    </div>
</x-layout.public-shell>
