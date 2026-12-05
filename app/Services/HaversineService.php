<?php

namespace App\Services;

class HaversineService
{
    public const NEAR_EPICENTER_THRESHOLD_KM = 150.0;

    private const EARTH_RADIUS_KM = 6371.0;

    public function calculateDistanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            sin($latDelta / 2) ** 2 +
            cos($latFrom) * cos($latTo) * (sin($lonDelta / 2) ** 2)
        ));

        return round($angle * self::EARTH_RADIUS_KM, 2);
    }

    public function isNearEpicenter(?float $distanceKm): bool
    {
        return $distanceKm !== null && $distanceKm < self::NEAR_EPICENTER_THRESHOLD_KM;
    }
}
