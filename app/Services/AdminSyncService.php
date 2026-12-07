<?php

namespace App\Services;

use App\Enums\AdminSyncOverallStatus;
use App\Enums\AdminSyncScope;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Models\SyncLog;

class AdminSyncService
{
    public function __construct(private readonly BmkgSyncService $bmkgSyncService) {}

    /**
     * @return array{
     *     overall_status: AdminSyncOverallStatus,
     *     message: string,
     *     synced_at: string,
     *     duration_ms: int,
     *     logs: list<SyncLog>
     * }
     */
    public function execute(AdminSyncScope $source = AdminSyncScope::All): array
    {
        $startedAt = hrtime(true);

        $logs = match ($source) {
            AdminSyncScope::Gempa => [$this->bmkgSyncService->syncEarthquakes(SyncTrigger::Admin)],
            AdminSyncScope::Nowcast => [$this->bmkgSyncService->syncWeatherAlerts(SyncTrigger::Admin)],
            AdminSyncScope::All => array_values($this->bmkgSyncService->syncAll(SyncTrigger::Admin)),
        };

        $durationMs = max(1, (int) round((hrtime(true) - $startedAt) / 1_000_000));
        $overallStatus = $this->resolveOverallStatus($logs);

        return [
            'overall_status' => $overallStatus,
            'message' => $this->buildSummaryMessage($overallStatus, $logs),
            'synced_at' => now('Asia/Jakarta')->toIso8601String(),
            'duration_ms' => $durationMs,
            'logs' => $logs,
        ];
    }

    /**
     * @param  list<SyncLog>  $logs
     */
    private function resolveOverallStatus(array $logs): AdminSyncOverallStatus
    {
        $successCount = 0;
        $failedCount = 0;

        foreach ($logs as $log) {
            if ($log->status === SyncStatus::Success) {
                $successCount++;
            } else {
                $failedCount++;
            }
        }

        if ($failedCount === 0) {
            return AdminSyncOverallStatus::Success;
        }

        if ($successCount === 0) {
            return AdminSyncOverallStatus::Failed;
        }

        return AdminSyncOverallStatus::Partial;
    }

    /**
     * @param  list<SyncLog>  $logs
     */
    private function buildSummaryMessage(AdminSyncOverallStatus $overallStatus, array $logs): string
    {
        $totalRecords = array_sum(array_map(
            static fn (SyncLog $log): int => $log->records_synced,
            $logs
        ));

        return match ($overallStatus) {
            AdminSyncOverallStatus::Success => "Sinkronisasi BMKG berhasil diselesaikan ({$totalRecords} data diperbarui).",
            AdminSyncOverallStatus::Partial => "Sinkronisasi BMKG selesai sebagian ({$totalRecords} data diperbarui, sebagian feed mengalami gangguan).",
            AdminSyncOverallStatus::Failed => 'Sinkronisasi BMKG gagal menghubungi server upstream. Data cache MySQL tetap dipertahankan.',
        };
    }
}
