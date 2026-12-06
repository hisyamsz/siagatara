<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\CitizenReportController;
use App\Http\Controllers\Public\EarthquakeController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\WeatherAlertController;
use App\Http\Controllers\Public\WeatherController;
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
    Route::get('/pantauan', function () {
        return view('pages.user.watched-locations.index');
    })->name('watched-locations.index');

    Route::get('/laporan/buat', function () {
        return view('pages.user.reports.create');
    })->name('reports.create');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        return view('pages.admin.dashboard');
    })->name('dashboard');
});

require __DIR__.'/auth.php';
