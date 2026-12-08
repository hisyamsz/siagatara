<?php

namespace App\Providers;

use App\Enums\ReportStatus;
use App\Enums\SyncSource;
use App\Models\CitizenReport;
use App\Models\User;
use App\Services\BmkgSyncService;
use App\Support\TelemetryFormatter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Gate::define('viewApiDocs', fn (?User $user): bool => true);

        ViewFacade::composer('components.layout.navbar', function (View $view): void {
            /** @var BmkgSyncService $syncService */
            $syncService = app(BmkgSyncService::class);
            $gempaSync = $syncService->latestSuccessfulSyncAt(SyncSource::BmkgGempa);
            $nowcastSync = $syncService->latestSuccessfulSyncAt(SyncSource::BmkgNowcast);

            $latestSync = collect([$gempaSync, $nowcastSync])
                ->filter()
                ->sortByDesc(fn (Carbon $dt): int => $dt->timestamp)
                ->first();

            $user = Auth::user();
            $watchedCount = $user instanceof User ? $user->watchedLocations()->count() : 0;

            $view->with([
                'shellLatestSyncAt' => $latestSync,
                'shellFreshnessLabel' => TelemetryFormatter::formatRelativeSync($latestSync),
                'shellCompactFreshnessLabel' => TelemetryFormatter::formatCompactSync($latestSync),
                'shellWatchedCount' => $watchedCount,
            ]);
        });

        ViewFacade::composer('components.layout.admin-shell', function (View $view): void {
            $pendingCount = CitizenReport::query()
                ->where('status', ReportStatus::Pending->value)
                ->count();

            $view->with([
                'adminPendingReportsCount' => $pendingCount,
            ]);
        });
    }
}
