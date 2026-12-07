<?php

use App\Http\Controllers\Admin\AdminCitizenReportController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminSyncLogController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Profile\ApiTokenController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\CitizenReportController;
use App\Http\Controllers\Public\EarthquakeController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\WeatherAlertController;
use App\Http\Controllers\Public\WeatherController;
use App\Http\Controllers\User\CitizenReportController as UserCitizenReportController;
use App\Http\Controllers\User\WatchedLocationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/gempa', [EarthquakeController::class, 'index'])->name('earthquakes.index');
Route::get('/gempa/{earthquake}', [EarthquakeController::class, 'show'])->name('earthquakes.show');
Route::get('/cuaca', WeatherController::class)->name('weather.index');
Route::get('/peringatan-dini', WeatherAlertController::class)->name('weather-alerts.index');
Route::get('/laporan', CitizenReportController::class)->name('reports.index');

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();

    return $user && $user->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('watched-locations.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/pantauan', [WatchedLocationController::class, 'index'])->name('watched-locations.index');
    Route::post('/pantauan', [WatchedLocationController::class, 'store'])->name('watched-locations.store');
    Route::post('/pantauan/{watchedLocation}/sync', [WatchedLocationController::class, 'sync'])->name('watched-locations.sync');
    Route::delete('/pantauan/{watchedLocation}', [WatchedLocationController::class, 'destroy'])->name('watched-locations.destroy');

    Route::get('/laporan-saya', [UserCitizenReportController::class, 'index'])->name('my-reports.index');
    Route::get('/laporan-saya/{citizenReport}/edit', [UserCitizenReportController::class, 'edit'])->name('my-reports.edit');
    Route::put('/laporan-saya/{citizenReport}', [UserCitizenReportController::class, 'update'])->name('my-reports.update');
    Route::delete('/laporan-saya/{citizenReport}', [UserCitizenReportController::class, 'destroy'])->name('my-reports.destroy');
    Route::get('/laporan/buat', [UserCitizenReportController::class, 'create'])->name('reports.create');
    Route::post('/laporan', [UserCitizenReportController::class, 'store'])->name('reports.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/profile/api-tokens', [ApiTokenController::class, 'index'])->name('profile.api-tokens.index');
    Route::post('/profile/api-tokens', [ApiTokenController::class, 'store'])->name('profile.api-tokens.store');
    Route::delete('/profile/api-tokens/{tokenId}', [ApiTokenController::class, 'destroy'])->name('profile.api-tokens.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/sync', [AdminDashboardController::class, 'sync'])->name('sync');

    Route::get('/laporan', [AdminCitizenReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export-csv', [AdminCitizenReportController::class, 'exportCsv'])->name('reports.export-csv');
    Route::patch('/laporan/{citizenReport}/moderate', [AdminCitizenReportController::class, 'moderate'])->name('reports.moderate');

    Route::get('/sync-logs', [AdminSyncLogController::class, 'index'])->name('sync-logs.index');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.update-role');
});

require __DIR__.'/auth.php';
