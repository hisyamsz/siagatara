<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AdminSyncRequest;
use App\Http\Resources\SyncLogResource;
use App\Services\AdminSyncService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Admin')]
class AdminSyncController extends Controller
{
    public function __construct(private readonly AdminSyncService $adminSyncService) {}

    /**
     * Picu sinkronisasi data BMKG secara langsung (khusus Administrator).
     */
    public function sync(AdminSyncRequest $request): JsonResponse
    {
        $result = $this->adminSyncService->execute($request->source());

        return response()->json([
            'overall_status' => $result['overall_status']->value,
            'message' => $result['message'],
            'synced_at' => $result['synced_at'],
            'duration_ms' => (int) $result['duration_ms'],
            'logs' => SyncLogResource::collection($result['logs']),
        ]);
    }
}
