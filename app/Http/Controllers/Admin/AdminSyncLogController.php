<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncLogFilterRequest;
use App\Services\SyncLogAuditService;
use Illuminate\View\View;

class AdminSyncLogController extends Controller
{
    public function index(SyncLogFilterRequest $request, SyncLogAuditService $auditService): View
    {
        $filters = $request->validated();

        return view('pages.admin.sync-logs.index', [
            'syncLogs' => $auditService->paginateLogs($filters),
            'filters' => [
                'source' => $filters['source'] ?? '',
                'status' => $filters['status'] ?? '',
                'triggered_by' => $filters['triggered_by'] ?? '',
            ],
            'summary' => $auditService->getSummaryMetrics(),
            'sourceCases' => SyncSource::cases(),
            'statusCases' => SyncStatus::cases(),
            'triggerCases' => SyncTrigger::cases(),
        ]);
    }
}
