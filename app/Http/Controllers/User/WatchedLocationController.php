<?php

namespace App\Http\Controllers\User;

use App\Enums\SyncTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreWatchedLocationRequest;
use App\Models\WatchedLocation;
use App\Services\BmkgSyncService;
use App\Services\WatchedLocationLifecycleService;
use App\Services\WatchedLocationMonitorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WatchedLocationController extends Controller
{
    public function __construct(
        private readonly BmkgSyncService $bmkgSyncService,
        private readonly WatchedLocationMonitorService $monitorService,
        private readonly WatchedLocationLifecycleService $lifecycleService,
    ) {}

    public function index(Request $request): View
    {
        $this->bmkgSyncService->ensureFreshEarthquakes();
        $this->bmkgSyncService->ensureFreshWeatherAlerts();

        $user = $request->user();
        $locations = $user->watchedLocations()
            ->latest('id')
            ->get();

        $monitoring = $this->monitorService->buildMonitoringCollection($locations);

        $prefillAdm4 = trim((string) $request->query('adm4', ''));
        $prefillLocation = $this->lifecycleService->resolvePrefillLocation($prefillAdm4);

        return view('pages.user.watched-locations.index', [
            'items' => $monitoring['items'],
            'latestEarthquake' => $monitoring['latest_earthquake'],
            'nearEpicenterCount' => $monitoring['near_epicenter_count'],
            'nowcastAlertCount' => $monitoring['nowcast_alert_count'],
            'locationCount' => $locations->count(),
            'maxQuota' => WatchedLocationMonitorService::MAX_QUOTA_PER_USER,
            'prefillAdm4' => $prefillAdm4,
            'prefillLocation' => $prefillLocation,
        ]);
    }

    public function store(StoreWatchedLocationRequest $request): RedirectResponse
    {
        $location = $this->lifecycleService->createForUser($request->user(), $request->validated());

        return redirect()
            ->route('watched-locations.index')
            ->with('status', "Wilayah \"{$location->label}\" berhasil ditambahkan ke daftar pantauan.");
    }

    public function sync(Request $request, WatchedLocation $watchedLocation): RedirectResponse
    {
        Gate::authorize('sync', $watchedLocation);

        $trigger = $request->user()->isAdmin() ? SyncTrigger::Admin : SyncTrigger::User;
        $result = $this->lifecycleService->syncLocation($watchedLocation, $trigger);

        return redirect()
            ->route('watched-locations.index')
            ->with($result['synced'] ? 'status' : 'warning', $result['message']);
    }

    public function destroy(WatchedLocation $watchedLocation): RedirectResponse
    {
        Gate::authorize('delete', $watchedLocation);

        $label = $watchedLocation->label;
        $watchedLocation->delete();

        return redirect()
            ->route('watched-locations.index')
            ->with('status', "Wilayah \"{$label}\" telah dihapus dari daftar pantauan.");
    }
}
