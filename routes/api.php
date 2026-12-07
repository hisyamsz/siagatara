<?php

use App\Http\Controllers\Api\V1\AdminSyncController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CitizenReportController;
use App\Http\Controllers\Api\V1\EarthquakeController;
use App\Http\Controllers\Api\V1\RegionProxyController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\WatchedLocationController;
use App\Http\Controllers\Api\V1\WeatherAlertController;
use App\Http\Controllers\Api\V1\WeatherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

    Route::get('/regions/{level}', [RegionProxyController::class, 'index']);
    Route::get('/weather/{adm4}', [WeatherController::class, 'show']);
    Route::get('/earthquakes', [EarthquakeController::class, 'index']);
    Route::get('/earthquakes/{id}', [EarthquakeController::class, 'show'])->whereNumber('id');
    Route::get('/weather-alerts', [WeatherAlertController::class, 'index']);
    Route::get('/reports', [CitizenReportController::class, 'index']);
    Route::get('/stats/summary', [StatsController::class, 'summary']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/watched-locations', [WatchedLocationController::class, 'index']);
        Route::post('/watched-locations', [WatchedLocationController::class, 'store']);
        Route::delete('/watched-locations/{watchedLocation}', [WatchedLocationController::class, 'destroy'])
            ->whereNumber('watchedLocation');

        Route::post('/reports', [CitizenReportController::class, 'store']);

        Route::post('/admin/sync', [AdminSyncController::class, 'sync'])
            ->middleware('admin');
    });
});
