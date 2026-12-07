<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AdminSyncRequest;
use App\Http\Resources\SyncLogResource;
use App\Services\AdminStatsService;
use App\Services\AdminSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(AdminStatsService $statsService): View
    {
        return view('pages.admin.dashboard', [
            'kpis' => $statsService->getKpis(),
        ]);
    }

    public function sync(AdminSyncRequest $request, AdminSyncService $adminSyncService): JsonResponse
    {
        $result = $adminSyncService->execute($request->source());

        return response()->json([
            'overall_status' => $result['overall_status']->value,
            'message' => $result['message'],
            'synced_at' => $result['synced_at'],
            'duration_ms' => $result['duration_ms'],
            'logs' => SyncLogResource::collection($result['logs']),
        ]);
    }
}
