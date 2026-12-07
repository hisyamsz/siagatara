<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StatsSummaryRequest;
use App\Services\AdminStatsService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Statistik')]
class StatsController extends Controller
{
    public function __construct(private readonly AdminStatsService $statsService) {}

    /**
     * Ambil ringkasan statistik operasional Siagatara (KPI, distribusi magnitudo, laporan warga, dan tren harian WIB).
     */
    public function summary(StatsSummaryRequest $request): JsonResponse
    {
        $summary = $this->statsService->getSummary($request->days());

        return response()->json([
            'data' => $summary,
            'meta' => [
                'generated_at' => now('Asia/Jakarta')->toIso8601String(),
            ],
        ]);
    }
}
