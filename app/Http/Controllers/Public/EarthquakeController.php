<?php

namespace App\Http\Controllers\Public;

use App\Enums\EarthquakeSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\EarthquakeFilterRequest;
use App\Models\Earthquake;
use App\Services\BmkgSyncService;
use Illuminate\View\View;

class EarthquakeController extends Controller
{
    public function index(EarthquakeFilterRequest $request, BmkgSyncService $syncService): View
    {
        $syncService->ensureFreshEarthquakes();

        $validated = $request->validated();
        $minMagnitude = isset($validated['min_magnitude']) && $validated['min_magnitude'] !== ''
            ? (float) $validated['min_magnitude']
            : null;
        $sourceType = isset($validated['source_type']) && $validated['source_type'] !== ''
            ? EarthquakeSource::from($validated['source_type'])
            : null;
        $search = $validated['search'] ?? null;

        $earthquakes = Earthquake::query()
            ->withCount([
                'citizenReports as verified_reports_count' => fn ($query) => $query->verified(),
            ])
            ->filter($minMagnitude, $sourceType, $search)
            ->orderByDesc('occurred_at')
            ->paginate(15)
            ->withQueryString();

        return view('pages.public.earthquakes.index', [
            'earthquakes' => $earthquakes,
            'filters' => [
                'min_magnitude' => $minMagnitude,
                'source_type' => $sourceType?->value ?? '',
                'search' => $search ?? '',
            ],
            'sources' => EarthquakeSource::cases(),
        ]);
    }

    public function show(Earthquake $earthquake): View
    {
        $verifiedReports = $earthquake->citizenReports()
            ->verified()
            ->with(['user:id,name'])
            ->orderByDesc('verified_at')
            ->orderByDesc('created_at')
            ->get();

        return view('pages.public.earthquakes.show', [
            'earthquake' => $earthquake,
            'verifiedReports' => $verifiedReports,
        ]);
    }
}
