<?php

namespace App\Http\Controllers\User;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreCitizenReportRequest;
use App\Http\Requests\User\UpdateCitizenReportRequest;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\WeatherAlert;
use App\Services\CitizenReportRateLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CitizenReportController extends Controller
{
    public function __construct(
        private readonly CitizenReportRateLimiter $rateLimiter,
    ) {}

    public function index(Request $request): View
    {
        $reports = $request->user()
            ->citizenReports()
            ->with(['earthquake', 'weatherAlert', 'verifier'])
            ->latest('id')
            ->paginate(10);

        return view('pages.user.reports.index', [
            'reports' => $reports,
            'remainingQuota' => $this->rateLimiter->remaining($request->user()),
            'maxQuota' => CitizenReportRateLimiter::MAX_ATTEMPTS,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $earthquakeId = $request->integer('earthquake_id');
        $preselectedEarthquake = $earthquakeId > 0 ? Earthquake::query()->find($earthquakeId) : null;

        $firstWatched = $user->watchedLocations()->whereNotNull('latitude')->whereNotNull('longitude')->first();
        $defaultCenter = $firstWatched
            ? ['lat' => $firstWatched->latitude, 'lng' => $firstWatched->longitude, 'zoom' => 11]
            : ['lat' => -2.5, 'lng' => 118.0, 'zoom' => 5];

        $references = $this->loadBmkgReferenceOptions($preselectedEarthquake);

        return view('pages.user.reports.create', [
            'categories' => ReportCategory::cases(),
            'severities' => ReportSeverity::cases(),
            'recentEarthquakes' => $references['earthquakes'],
            'activeAlerts' => $references['alerts'],
            'preselectedEarthquake' => $preselectedEarthquake,
            'defaultCenter' => $defaultCenter,
            'remainingQuota' => $this->rateLimiter->remaining($user),
            'maxQuota' => CitizenReportRateLimiter::MAX_ATTEMPTS,
        ]);
    }

    public function store(StoreCitizenReportRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Rate limit checked strictly AFTER validation succeeds so form typos never consume quota.
        $this->rateLimiter->hitOrFail($user);

        CitizenReport::query()->create([
            ...$this->extractReportAttributes($request->validated()),
            'user_id' => $user->id,
            'status' => ReportStatus::Pending,
        ]);

        return redirect()
            ->route('my-reports.index')
            ->with('status', 'Laporan kondisi Anda berhasil dikirim dengan status Menunggu Verifikasi.');
    }

    public function edit(CitizenReport $citizenReport): View
    {
        Gate::authorize('update', $citizenReport);

        $citizenReport->load(['earthquake', 'weatherAlert']);
        $references = $this->loadBmkgReferenceOptions($citizenReport->earthquake, $citizenReport->weatherAlert);

        return view('pages.user.reports.edit', [
            'report' => $citizenReport,
            'categories' => ReportCategory::cases(),
            'severities' => ReportSeverity::cases(),
            'recentEarthquakes' => $references['earthquakes'],
            'activeAlerts' => $references['alerts'],
            'defaultCenter' => [
                'lat' => $citizenReport->latitude,
                'lng' => $citizenReport->longitude,
                'zoom' => 13,
            ],
        ]);
    }

    public function update(UpdateCitizenReportRequest $request, CitizenReport $citizenReport): RedirectResponse
    {
        $citizenReport->update($this->extractReportAttributes($request->validated()));

        return redirect()
            ->route('my-reports.index')
            ->with('status', 'Laporan kondisi berhasil diperbarui.');
    }

    public function destroy(CitizenReport $citizenReport): RedirectResponse
    {
        Gate::authorize('delete', $citizenReport);

        $citizenReport->delete();

        return redirect()
            ->route('my-reports.index')
            ->with('status', 'Laporan kondisi berhasil dihapus.');
    }

    /**
     * @return array{earthquakes: Collection<int, Earthquake>, alerts: Collection<int, WeatherAlert>}
     */
    private function loadBmkgReferenceOptions(?Earthquake $includeEarthquake = null, ?WeatherAlert $includeAlert = null): array
    {
        $earthquakes = Earthquake::query()->orderByDesc('occurred_at')->limit(15)->get();
        if ($includeEarthquake !== null && ! $earthquakes->contains('id', $includeEarthquake->id)) {
            $earthquakes->prepend($includeEarthquake);
        }

        $alerts = WeatherAlert::query()->active()->orderByDesc('published_at')->get();
        if ($includeAlert !== null && ! $alerts->contains('id', $includeAlert->id)) {
            $alerts->prepend($includeAlert);
        }

        return ['earthquakes' => $earthquakes, 'alerts' => $alerts];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractReportAttributes(array $validated): array
    {
        return [
            'earthquake_id' => $validated['earthquake_id'] ?? null,
            'weather_alert_id' => $validated['weather_alert_id'] ?? null,
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'location_name' => trim((string) $validated['location_name']),
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'description' => trim((string) $validated['description']),
        ];
    }
}
