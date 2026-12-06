<x-ui.card>
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Tren Suhu 3 Hari (Per 3 Jam)</h2>
            <p class="text-label font-normal text-text-secondary">
                Fluktuasi suhu udara berdasarkan seluruh titik prakiraan BMKG.
            </p>
        </div>

        <span
            x-text="chartSummaryText"
            class="rounded-sm border border-border-hairline bg-bg-subtle px-2.5 py-1 font-mono text-telemetry font-telemetry text-text-primary"
        >
            Memuat data grafik...
        </span>
    </div>

    <div class="relative mt-4 h-64 w-full">
        <div
            x-show="loading || !forecast || !(forecast.days && forecast.days.length)"
            class="flex h-full items-center justify-center rounded-sm border border-border-hairline bg-bg-subtle text-label text-text-secondary"
        >
            <span x-text="loading ? 'Menyiapkan grafik suhu...' : 'Grafik suhu belum tersedia untuk wilayah ini.'"></span>
        </div>

        <canvas
            x-ref="tempChartCanvas"
            x-show="!loading && forecast && forecast.days && forecast.days.length"
            aria-label="Grafik tren suhu 3 hari"
        ></canvas>
    </div>
</x-ui.card>
