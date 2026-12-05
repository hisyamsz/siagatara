<?php

use App\Services\HaversineService;

test('calculates great-circle distance in kilometers accurately', function () {
    $service = new HaversineService;

    // Jakarta Pusat (-6.1647, 106.8454) to Bandung (-6.9083, 107.6270) is ~119 km
    $distance = $service->calculateDistanceKm(-6.1647, 106.8454, -6.9083, 107.6270);

    expect($distance)->toBeGreaterThan(115.0)->toBeLessThan(125.0);
    expect($service->isNearEpicenter($distance))->toBeTrue();
});

test('flags distances at or above 150 km as not near epicenter', function () {
    $service = new HaversineService;

    expect($service->isNearEpicenter(149.99))->toBeTrue();
    expect($service->isNearEpicenter(150.0))->toBeFalse();
    expect($service->isNearEpicenter(null))->toBeFalse();
});
