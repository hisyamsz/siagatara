@props([
    'kpis',
])

<section aria-label="Ringkasan KPI Operasional" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    {{-- KPI 1: Total Gempa Terarsip --}}
    <div class="rounded-md border border-border-hairline bg-bg-surface p-4 sm:p-5">
        <p class="text-label font-semibold text-text-secondary">Total Gempa Terarsip</p>
        <p data-kpi="total_earthquakes" class="mt-2 font-mono text-display font-telemetry font-semibold text-text-primary">
            {{ number_format($kpis['total_earthquakes'], 0, ',', '.') }}
        </p>
        <p class="mt-1.5 text-telemetry font-telemetry text-text-secondary">
            <span data-kpi="earthquakes_last_24h" class="font-mono">+{{ $kpis['earthquakes_last_24h'] }}</span> dalam 24 jam terakhir
        </p>
    </div>

    {{-- KPI 2: Peringatan Dini Aktif --}}
    <div class="rounded-md border border-border-hairline bg-bg-surface p-4 sm:p-5">
        <p class="text-label font-semibold text-text-secondary">Peringatan Dini Aktif</p>
        <p data-kpi="active_nowcast_alerts" class="mt-2 font-mono text-display font-telemetry font-semibold text-semantic-nowcast-ink">
            {{ number_format($kpis['active_nowcast_alerts'], 0, ',', '.') }}
        </p>
        <p class="mt-1.5 text-telemetry font-telemetry text-text-secondary">
            <span data-kpi="active_nowcast_provinces" class="font-mono">{{ $kpis['active_nowcast_provinces'] }}</span> provinsi terdampak
        </p>
    </div>

    {{-- KPI 3: Laporan Pending / Terverifikasi --}}
    <div class="rounded-md border border-border-hairline bg-bg-surface p-4 sm:p-5">
        <p class="text-label font-semibold text-text-secondary">Laporan Pending / Terverifikasi</p>
        <p class="mt-2 font-mono text-display font-telemetry font-semibold text-text-primary">
            <span data-kpi="reports_pending" class="text-semantic-nowcast-ink">{{ $kpis['reports_pending'] }}</span>
            <span class="text-text-secondary">/</span>
            <span data-kpi="reports_verified" class="text-semantic-verified-ink">{{ $kpis['reports_verified'] }}</span>
        </p>
        <p class="mt-1.5 text-telemetry font-telemetry text-text-secondary">
            Total <span data-kpi="reports_total" class="font-mono">{{ $kpis['reports_total'] }}</span> laporan masuk
        </p>
    </div>

    {{-- KPI 4: Tingkat Sukses Sync BMKG --}}
    <div class="rounded-md border border-border-hairline bg-bg-surface p-4 sm:p-5">
        <p class="text-label font-semibold text-text-secondary">Tingkat Sukses Sync BMKG</p>
        <p data-kpi="sync_success_rate" class="mt-2 font-mono text-display font-telemetry font-semibold text-brand-primary">
            {{ number_format((float) $kpis['sync_success_rate'], 1, '.', '') }}%
        </p>
        <p class="mt-1.5 text-telemetry font-telemetry text-text-secondary">
            <span data-kpi="sync_success_count" class="font-mono">{{ $kpis['sync_success_count'] }}</span> berhasil ·
            <span data-kpi="sync_failed_count" class="font-mono">{{ $kpis['sync_failed_count'] }}</span> gagal
        </p>
    </div>
</section>
