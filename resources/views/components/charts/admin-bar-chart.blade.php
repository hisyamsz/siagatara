<x-ui.card>
    <div class="flex items-start justify-between gap-3 border-b border-border-hairline pb-3">
        <div>
            <h2 class="text-title font-semibold text-text-primary">Distribusi Magnitudo Gempa</h2>
            <p class="mt-0.5 text-label text-text-secondary">Sebaran arsip gempa BMKG berdasarkan rentang magnitudo</p>
        </div>
    </div>
    <div class="relative mt-4 h-[250px]">
        <canvas data-chart="magnitude" aria-label="Grafik distribusi magnitudo gempa BMKG"></canvas>
    </div>
</x-ui.card>
