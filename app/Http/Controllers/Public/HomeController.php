<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\WeatherAlert;
use App\Services\BmkgSyncService;
use App\Services\HomePortalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        BmkgSyncService $syncService,
        HomePortalService $homePortalService
    ): View {
        $syncService->ensureFreshEarthquakes();
        $syncService->ensureFreshWeatherAlerts();

        $latestActiveAlert = WeatherAlert::query()
            ->active()
            ->orderByDesc('published_at')
            ->first();

        $activeProvincesCount = WeatherAlert::query()
            ->active()
            ->whereNotNull('province')
            ->distinct('province')
            ->count('province');

        $highlightEarthquake = Earthquake::query()
            ->latestHighlight()
            ->first()
            ?? Earthquake::query()->orderByDesc('occurred_at')->first();

        $quickWeatherTarget = $homePortalService->resolveQuickWeatherTarget($request->user());
        $quickWeatherData = $syncService->getWarmWeatherForecast($quickWeatherTarget['adm4']);

        $verifiedReports = CitizenReport::query()
            ->verified()
            ->with([
                'user:id,name',
                'earthquake:id,magnitude,region',
                'weatherAlert:id,title,province',
            ])
            ->orderByDesc('verified_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('pages.public.home', [
            'latestActiveAlert' => $latestActiveAlert,
            'activeProvincesCount' => $activeProvincesCount,
            'highlightEarthquake' => $highlightEarthquake,
            'quickWeatherTarget' => $quickWeatherTarget,
            'quickWeatherData' => $quickWeatherData,
            'verifiedReports' => $verifiedReports,
            'mapEarthquakes' => $homePortalService->buildMapEarthquakesPayload(),
            'mapReports' => $homePortalService->buildMapReportsPayload(),
        ]);
    }
}
