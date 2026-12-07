@props([
    'summary',
])

<section aria-label="Ringkasan keandalan sinkronisasi" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <div class="rounded-md border border-border-hairline bg-bg-surface p-4">
        <p class="text-label font-semibold text-text-secondary">Total Catatan Audit</p>
        <p class="mt-2 font-mono text-display font-telemetry font-semibold text-text-primary">
            {{ number_format($summary['total_count'], 0, ',', '.') }}
        </p>
        <p class="mt-1 text-telemetry text-text-secondary">Seluruh eksekusi sinkronisasi</p>
    </div>

    <div class="rounded-md border border-border-hairline bg-bg-surface p-4">
        <p class="text-label font-semibold text-text-secondary">Tingkat Keberhasilan</p>
        <p class="mt-2 font-mono text-display font-telemetry font-semibold text-semantic-verified-ink">
            {{ number_format($summary['success_rate'], 1, '.', '') }}%
        </p>
        <p class="mt-1 text-telemetry text-text-secondary">Rasio sinkronisasi berhasil</p>
    </div>

    <div class="rounded-md border border-border-hairline bg-bg-surface p-4">
        <p class="text-label font-semibold text-text-secondary">Total Kegagalan</p>
        <p class="mt-2 font-mono text-display font-telemetry font-semibold {{ $summary['failed_count'] > 0 ? 'text-semantic-seismic-ink' : 'text-text-primary' }}">
            {{ number_format($summary['failed_count'], 0, ',', '.') }}
        </p>
        <p class="mt-1 text-telemetry text-text-secondary">Fallback data lokal aktif</p>
    </div>

    <div class="rounded-md border border-border-hairline bg-bg-surface p-4">
        <p class="text-label font-semibold text-text-secondary">Rata-Rata Durasi</p>
        <p class="mt-2 font-mono text-display font-telemetry font-semibold text-brand-primary">
            {{ $summary['avg_duration_ms'] }} ms
        </p>
        <p class="mt-1 text-telemetry text-text-secondary">Latensi proses sinkronisasi</p>
    </div>
</section>
