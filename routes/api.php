<?php

use App\Http\Controllers\Api\V1\CitizenReportController;
use App\Http\Controllers\Api\V1\EarthquakeController;
use App\Http\Controllers\Api\V1\RegionProxyController;
use App\Http\Controllers\Api\V1\WeatherAlertController;
use App\Http\Controllers\Api\V1\WeatherController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function (): void {
    Route::get('/regions/{level}', [RegionProxyController::class, 'index']);
    Route::get('/weather/{adm4}', [WeatherController::class, 'show']);
    Route::get('/earthquakes', [EarthquakeController::class, 'index']);
    Route::get('/earthquakes/{id}', [EarthquakeController::class, 'show'])->whereNumber('id');
    Route::get('/weather-alerts', [WeatherAlertController::class, 'index']);
    Route::get('/reports', [CitizenReportController::class, 'index']);
});
