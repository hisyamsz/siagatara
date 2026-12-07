<x-ui.card>
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Proporsi Laporan Warga</h2>
            <p class="mt-0.5 text-label text-text-secondary">Komposisi laporan berdasarkan kategori atau status moderasi</p>
        </div>
        <div class="inline-flex rounded-sm border border-border-hairline bg-bg-subtle p-0.5" role="tablist" aria-label="Mode grafik laporan warga">
            <button
                type="button"
                data-doughnut-mode="category"
                aria-pressed="true"
                class="rounded-sm bg-bg-surface px-2.5 py-1 text-label font-semibold text-text-primary transition-colors"
            >
                Per Kategori
            </button>
            <button
                type="button"
                data-doughnut-mode="status"
                aria-pressed="false"
                class="rounded-sm px-2.5 py-1 text-label font-semibold text-text-secondary transition-colors hover:text-text-primary"
            >
                Per Status
            </button>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-1 items-center gap-4 sm:grid-cols-12">
        <div class="relative mx-auto h-[210px] w-[210px] sm:col-span-5">
            <canvas data-chart="reports-doughnut" aria-label="Grafik proporsi laporan warga"></canvas>
            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                <span data-doughnut-total class="font-mono text-headline font-telemetry font-semibold text-text-primary">0</span>
                <span class="text-telemetry text-text-secondary">Total</span>
            </div>
        </div>
        <ul data-doughnut-legend class="space-y-2 sm:col-span-7"></ul>
    </div>
</x-ui.card>
