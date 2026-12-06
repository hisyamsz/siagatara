<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\WeatherAlertFilterRequest;
use App\Models\WeatherAlert;
use App\Services\BmkgSyncService;
use Illuminate\View\View;

class WeatherAlertController extends Controller
{
    public function __invoke(WeatherAlertFilterRequest $request, BmkgSyncService $syncService): View
    {
        $syncService->ensureFreshWeatherAlerts();

        $validated = $request->validated();
        $status = $validated['status'] ?? 'active';
        $province = isset($validated['province']) && trim($validated['province']) !== ''
            ? trim($validated['province'])
            : null;

        $query = WeatherAlert::query();

        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($province !== null) {
            $query->forProvince($province);
        }

        $alerts = $query->orderByDesc('published_at')
            ->paginate(15)
            ->withQueryString();

        $provinces = WeatherAlert::query()
            ->whereNotNull('province')
            ->where('province', '!=', '')
            ->distinct()
            ->orderBy('province')
            ->pluck('province');

        return view('pages.public.weather-alerts.index', [
            'alerts' => $alerts,
            'provinces' => $provinces,
            'activeStatus' => $status,
            'selectedProvince' => $province ?? '',
        ]);
    }
}
