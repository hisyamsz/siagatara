<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExternalFetchStatus;
use App\Enums\SyncTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ShowWeatherRequest;
use App\Services\BmkgSyncService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

#[Group('Cuaca & Wilayah')]
class WeatherController extends Controller
{
    public function __construct(private readonly BmkgSyncService $syncService) {}

    /**
     * Ambil prakiraan cuaca 3 harian BMKG untuk kode kelurahan/desa (adm4).
     */
    public function show(ShowWeatherRequest $request, string $adm4): JsonResponse
    {
        $result = $this->syncService->syncWeatherForecast($adm4, SyncTrigger::System);

        return match ($result['status']) {
            ExternalFetchStatus::Ok, ExternalFetchStatus::Stale => response()->json(['data' => $result['data']]),
            ExternalFetchStatus::NotFound => response()->json([
                'message' => 'Data prakiraan cuaca untuk kode wilayah adm4 tersebut tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND),
            ExternalFetchStatus::Unavailable => response()->json([
                'message' => 'Layanan prakiraan cuaca BMKG sedang tidak dapat dihubungi dan belum ada data cache tersimpan.',
            ], Response::HTTP_SERVICE_UNAVAILABLE),
        };
    }
}
