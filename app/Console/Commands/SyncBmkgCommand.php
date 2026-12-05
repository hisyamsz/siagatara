<?php

namespace App\Console\Commands;

use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Services\BmkgSyncService;
use Illuminate\Console\Command;

class SyncBmkgCommand extends Command
{
    protected $signature = 'siagatara:sync-bmkg {--source=all : Sumber data yang disinkronkan (all|gempa|nowcast)}';

    protected $description = 'Sinkronisasi data gempa bumi dan peringatan dini cuaca (nowcast) resmi BMKG ke MySQL';

    public function handle(BmkgSyncService $syncService): int
    {
        $source = strtolower((string) $this->option('source'));

        if (! in_array($source, ['all', 'gempa', 'nowcast'], true)) {
            $this->error("Opsi --source='{$source}' tidak valid. Gunakan: all, gempa, atau nowcast.");

            return self::FAILURE;
        }

        $logs = match ($source) {
            'gempa' => [$syncService->syncEarthquakes(SyncTrigger::Artisan)],
            'nowcast' => [$syncService->syncWeatherAlerts(SyncTrigger::Artisan)],
            default => array_values($syncService->syncAll(SyncTrigger::Artisan)),
        };

        $rows = array_map(fn ($log): array => [
            $log->source->value,
            $log->status->value,
            $log->records_synced,
            $log->http_status ?? '-',
            "{$log->duration_ms} ms",
            $log->error_message ?? '-',
        ], $logs);

        $this->table(
            ['Sumber', 'Status', 'Record', 'HTTP', 'Durasi', 'Pesan Error'],
            $rows
        );

        $hasFailure = collect($logs)->contains(fn ($log) => $log->status === SyncStatus::Failed);

        return $hasFailure ? self::FAILURE : self::SUCCESS;
    }
}
