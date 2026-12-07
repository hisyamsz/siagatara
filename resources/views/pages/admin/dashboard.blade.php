<x-layout.admin-shell title="Dashboard Analitik & Sinkronisasi BMKG | Siagatara">
    <div
        class="mx-auto max-w-[1440px] space-y-5 px-4 py-6 sm:px-6"
        data-admin-dashboard
        data-sync-url="{{ route('admin.sync') }}"
        data-stats-url="{{ url('/api/v1/stats/summary') }}"
    >
        {{-- Header & Primary Actions --}}
        <header class="flex flex-wrap items-start justify-between gap-4 border-b border-border-hairline pb-4">
            <div>
                <h1 class="text-headline font-semibold text-text-primary">Dashboard Analitik & Sinkronisasi BMKG</h1>
                <p class="mt-1 text-body text-text-secondary">
                    Pemantauan KPI operasional, sinkronisasi langsung feed BMKG, dan distribusi aktivitas gempa serta laporan warga.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-ui.button :href="route('admin.reports.export-csv')" variant="secondary" size="md">
                    <svg class="h-4 w-4 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Export CSV Laporan</span>
                </x-ui.button>

                <button
                    type="button"
                    data-sync-button
                    class="inline-flex h-9 items-center justify-center gap-2 rounded-sm border border-brand-primary bg-brand-primary px-4 text-label font-semibold text-text-on-dark transition-colors hover:border-shell-dark-elevated hover:bg-shell-dark-elevated focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary/40 disabled:pointer-events-none disabled:opacity-60"
                >
                    <svg data-sync-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                    </svg>
                    <span data-sync-label>Sync All BMKG</span>
                </button>
            </div>
        </header>

        {{-- Live AJAX Sync Result Banner --}}
        <div
            data-sync-banner
            class="hidden rounded-md border px-4 py-3 text-label"
            role="status"
            aria-live="polite"
        ></div>

        {{-- 4-Column Operational KPI Strip --}}
        <x-admin.kpi-strip :kpis="$kpis" />

        {{-- 3 Modular Chart.js Visualizations --}}
        <section aria-label="Visualisasi Analitik Operasional" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <x-charts.admin-bar-chart />
                <x-charts.admin-doughnut-chart />
            </div>
            <x-charts.admin-trend-chart />
        </section>
    </div>
</x-layout.admin-shell>
