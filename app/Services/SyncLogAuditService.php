<?php

namespace App\Services;

use App\Enums\SyncStatus;
use App\Models\SyncLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SyncLogAuditService
{
    /**
     * @return array{total_count: int, success_count: int, success_rate: float, failed_count: int, avg_duration_ms: int}
     */
    public function getSummaryMetrics(): array
    {
        $summaryStats = SyncLog::query()
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as success_count', [SyncStatus::Success->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed_count', [SyncStatus::Failed->value])
            ->selectRaw('AVG(duration_ms) as avg_duration_ms')
            ->first();

        $totalCount = (int) ($summaryStats?->total_count ?? 0);
        $successCount = (int) ($summaryStats?->success_count ?? 0);
        $failedCount = (int) ($summaryStats?->failed_count ?? 0);

        return [
            'total_count' => $totalCount,
            'success_count' => $successCount,
            'success_rate' => $totalCount > 0 ? round(($successCount / $totalCount) * 100, 1) : 0.0,
            'failed_count' => $failedCount,
            'avg_duration_ms' => $totalCount > 0 ? (int) round((float) ($summaryStats?->avg_duration_ms ?? 0)) : 0,
        ];
    }

    /**
     * @param  array{source?: string|null, status?: string|null, triggered_by?: string|null}  $filters
     */
    public function paginateLogs(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return SyncLog::query()
            ->when($filters['source'] ?? null, fn ($query, string $source) => $query->where('source', $source))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['triggered_by'] ?? null, fn ($query, string $trigger) => $query->where('triggered_by', $trigger))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
