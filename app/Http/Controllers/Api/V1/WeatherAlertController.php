<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SyncSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndexWeatherAlertsRequest;
use App\Http\Resources\WeatherAlertResource;
use App\Models\WeatherAlert;
use App\Services\BmkgSyncService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Cuaca & Wilayah')]
class WeatherAlertController extends Controller
{
    public function __construct(private readonly BmkgSyncService $syncService) {}

    /**
     * Ambil daftar peringatan dini cuaca (nowcast) BMKG.
     */
    public function index(IndexWeatherAlertsRequest $request): AnonymousResourceCollection
    {
        $this->syncService->ensureFreshWeatherAlerts();

        $validated = $request->validated();

        $alerts = WeatherAlert::query()
            ->when($request->activeOnly(), fn ($query) => $query->active())
            ->when(! empty($validated['province']), fn ($query) => $query->forProvince($validated['province']))
            ->orderByDesc('published_at')
            ->paginate((int) ($validated['per_page'] ?? 15));

        $lastSyncedAt = $this->syncService->latestSuccessfulSyncAt(SyncSource::BmkgNowcast);

        return WeatherAlertResource::collection($alerts)->additional([
            'meta' => [
                'last_synced_at' => $lastSyncedAt?->toIso8601String(),
            ],
        ]);
    }
}
