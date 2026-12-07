<x-ui.card>
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Tren Harian: Gempa BMKG vs Laporan Warga</h2>
            <p class="mt-0.5 text-label text-text-secondary">Perbandingan jumlah gempa BMKG dan laporan warga masuk harian (WIB)</p>
        </div>
        <div class="inline-flex rounded-sm border border-border-hairline bg-bg-subtle p-0.5" role="group" aria-label="Rentang hari tren harian">
            <button
                type="button"
                data-trend-days="7"
                aria-pressed="false"
                class="rounded-sm px-2.5 py-1 font-mono text-telemetry font-telemetry font-semibold text-text-secondary transition-colors hover:text-text-primary"
            >
                7 Hari
            </button>
            <button
                type="button"
                data-trend-days="14"
                aria-pressed="true"
                class="rounded-sm bg-bg-surface px-2.5 py-1 font-mono text-telemetry font-telemetry font-semibold text-text-primary transition-colors"
            >
                14 Hari
            </button>
        </div>
    </div>
    <div class="relative mt-4 h-[280px]">
        <canvas data-chart="daily-trend" aria-label="Grafik tren harian gempa BMKG dan laporan warga"></canvas>
    </div>
</x-ui.card>
