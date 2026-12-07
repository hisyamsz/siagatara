<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreWatchedLocationRequest;
use App\Http\Resources\EarthquakeResource;
use App\Http\Resources\WatchedLocationResource;
use App\Models\WatchedLocation;
use App\Services\BmkgSyncService;
use App\Services\WatchedLocationLifecycleService;
use App\Services\WatchedLocationMonitorService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

#[Group('Wilayah Pantauan')]
class WatchedLocationController extends Controller
{
    public function __construct(
        private readonly BmkgSyncService $bmkgSyncService,
        private readonly WatchedLocationMonitorService $monitorService,
        private readonly WatchedLocationLifecycleService $lifecycleService,
    ) {}

    /**
     * Ambil daftar wilayah pantauan pribadi pengguna beserta status gempa, nowcast, dan cuaca terkini.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->bmkgSyncService->ensureFreshEarthquakes();
        $this->bmkgSyncService->ensureFreshWeatherAlerts();

        $locations = $request->user()
            ->watchedLocations()
            ->latest('id')
            ->get();

        $monitoring = $this->monitorService->buildMonitoringCollection($locations);
        $latestEarthquake = $monitoring['latest_earthquake'];

        return WatchedLocationResource::collection($monitoring['items'])->additional([
            'meta' => [
                'quota_used' => $locations->count(),
                'quota_max' => WatchedLocationMonitorService::MAX_QUOTA_PER_USER,
                'near_epicenter_count' => $monitoring['near_epicenter_count'],
                'nowcast_alert_count' => $monitoring['nowcast_alert_count'],
                'latest_earthquake' => $latestEarthquake !== null ? new EarthquakeResource($latestEarthquake) : null,
            ],
        ]);
    }

    /**
     * Tambah wilayah pantauan baru dengan resolusi otomatis wilayah administratif dari BMKG atau lokasi populer.
     */
    public function store(StoreWatchedLocationRequest $request): JsonResponse
    {
        $location = $this->lifecycleService->createForUser($request->user(), $request->validated());
        $monitoring = $this->monitorService->buildMonitoringCollection(collect([$location]));

        return (new WatchedLocationResource($monitoring['items'][0]))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Hapus wilayah pantauan pribadi milik pengguna yang terautentikasi.
     */
    public function destroy(WatchedLocation $watchedLocation): JsonResponse
    {
        Gate::authorize('delete', $watchedLocation);

        $label = $watchedLocation->label;
        $watchedLocation->delete();

        return response()->json([
            'message' => "Wilayah \"{$label}\" telah dihapus dari daftar pantauan.",
        ]);
    }
}
