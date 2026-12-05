<?php

namespace App\Services;

use Carbon\Carbon;

class WeatherForecastService
{
    /**
     * @return array<string, mixed>|null
     */
    public function normalize(mixed $payload): ?array
    {
        if (! is_array($payload)) {
            return null;
        }

        $location = $payload['lokasi'] ?? data_get($payload, 'data.0.lokasi');
        $forecastGroups = data_get($payload, 'data.0.cuaca');

        if (! is_array($location) || ! is_array($forecastGroups) || $forecastGroups === []) {
            return null;
        }

        $slots = $this->extractForecastSlots($forecastGroups);

        if ($slots === []) {
            return null;
        }

        $timezone = $this->resolveTimezone((string) ($location['timezone'] ?? 'Asia/Jakarta'));

        return [
            'location' => [
                'adm4_code' => (string) ($location['adm4'] ?? ''),
                'province' => trim((string) ($location['provinsi'] ?? '')),
                'regency' => trim((string) ($location['kotkab'] ?? '')),
                'district' => trim((string) ($location['kecamatan'] ?? '')),
                'village' => trim((string) ($location['desa'] ?? '')),
                'latitude' => isset($location['lat']) ? (float) $location['lat'] : null,
                'longitude' => isset($location['lon']) ? (float) $location['lon'] : null,
                'timezone' => $timezone,
            ],
            'current' => $this->pickCurrentSlot($slots, $timezone),
            'days' => $this->buildDailySummaries($slots),
            'synced_at' => now()->toIso8601String(),
            'is_stale' => false,
        ];
    }

    /**
     * Recompute the active forecast slot relative to now() so cached payloads stay current.
     *
     * @param  array<string, mixed>  $forecast
     * @return array<string, mixed>
     */
    public function withDynamicCurrentSlot(array $forecast, bool $isStale = false): array
    {
        $slots = [];

        foreach (($forecast['days'] ?? []) as $day) {
            foreach (($day['forecasts'] ?? []) as $slot) {
                if (is_array($slot)) {
                    $slots[] = $slot;
                }
            }
        }

        if ($slots !== []) {
            $timezone = $this->resolveTimezone((string) data_get($forecast, 'location.timezone', 'Asia/Jakarta'));
            $forecast['current'] = $this->pickCurrentSlot($slots, $timezone);
        }

        $forecast['is_stale'] = $isStale;

        return $forecast;
    }

    /**
     * @param  array<int, mixed>  $forecastGroups
     * @return list<array<string, mixed>>
     */
    private function extractForecastSlots(array $forecastGroups): array
    {
        $slots = [];

        foreach ($forecastGroups as $group) {
            if (! is_array($group)) {
                continue;
            }

            foreach ($group as $slot) {
                if (! is_array($slot) || empty($slot['local_datetime'])) {
                    continue;
                }

                $slots[] = $this->normalizeForecastSlot($slot);
            }
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $slot
     * @return array<string, mixed>
     */
    private function normalizeForecastSlot(array $slot): array
    {
        $rawImageUrl = trim((string) ($slot['image'] ?? ''));

        return [
            'local_datetime' => (string) $slot['local_datetime'],
            'utc_datetime' => (string) ($slot['utc_datetime'] ?? ''),
            'temperature_c' => (int) round((float) ($slot['t'] ?? 0)),
            'humidity_pct' => (int) round((float) ($slot['hu'] ?? 0)),
            'wind_speed_kmh' => (float) ($slot['ws'] ?? 0),
            'wind_direction' => (string) ($slot['wd'] ?? ''),
            'cloud_cover_pct' => (int) round((float) ($slot['tcc'] ?? 0)),
            'precipitation_mm' => (float) ($slot['tp'] ?? 0),
            'weather_desc' => trim((string) ($slot['weather_desc'] ?? '')),
            'icon_url' => $rawImageUrl !== '' ? str_replace(' ', '%20', $rawImageUrl) : '',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $slots
     * @return list<array<string, mixed>>
     */
    private function buildDailySummaries(array $slots): array
    {
        $groupedByDate = [];

        foreach ($slots as $slot) {
            $dateKey = substr($slot['local_datetime'], 0, 10);
            $groupedByDate[$dateKey][] = $slot;
        }

        $days = [];

        foreach ($groupedByDate as $date => $forecasts) {
            $temperatures = array_column($forecasts, 'temperature_c');
            $dominant = $this->pickDominantForecast($forecasts);

            $days[] = [
                'date' => $date,
                'temp_min_c' => min($temperatures),
                'temp_max_c' => max($temperatures),
                'dominant_weather_desc' => $dominant['weather_desc'],
                'dominant_icon_url' => $dominant['icon_url'],
                'forecasts' => $forecasts,
            ];
        }

        return $days;
    }

    /**
     * @param  list<array<string, mixed>>  $slots
     * @return array<string, mixed>
     */
    private function pickCurrentSlot(array $slots, string $timezone): array
    {
        $nowTimestamp = now()->utc()->timestamp;
        $latestPastSlot = null;
        $latestPastTimestamp = null;

        foreach ($slots as $slot) {
            $slotTimestamp = $this->slotTimestampUtc($slot, $timezone);

            if ($slotTimestamp <= $nowTimestamp && ($latestPastTimestamp === null || $slotTimestamp >= $latestPastTimestamp)) {
                $latestPastSlot = $slot;
                $latestPastTimestamp = $slotTimestamp;
            }
        }

        return $latestPastSlot ?? $slots[0];
    }

    /**
     * @param  array<string, mixed>  $slot
     */
    private function slotTimestampUtc(array $slot, string $timezone): int
    {
        $utcDatetime = trim((string) ($slot['utc_datetime'] ?? ''));

        if ($utcDatetime !== '') {
            return Carbon::parse($utcDatetime, 'UTC')->timestamp;
        }

        // Fall back to the location's own timezone (WIB/WITA/WIT) when utc_datetime is absent.
        return Carbon::parse((string) $slot['local_datetime'], $timezone)->utc()->timestamp;
    }

    /**
     * @param  list<array<string, mixed>>  $forecasts
     * @return array<string, mixed>
     */
    private function pickDominantForecast(array $forecasts): array
    {
        foreach ($forecasts as $forecast) {
            if (str_contains($forecast['local_datetime'], '12:00:00') || str_contains($forecast['local_datetime'], '13:00:00')) {
                return $forecast;
            }
        }

        return $forecasts[(int) floor(count($forecasts) / 2)];
    }

    private function resolveTimezone(string $rawTimezone): string
    {
        return match (trim($rawTimezone)) {
            '+0700', 'WIB', 'Asia/Jakarta' => 'Asia/Jakarta',
            '+0800', 'WITA', 'Asia/Makassar' => 'Asia/Makassar',
            '+0900', 'WIT', 'Asia/Jayapura' => 'Asia/Jayapura',
            default => in_array($rawTimezone, timezone_identifiers_list(), true) ? $rawTimezone : 'Asia/Jakarta',
        };
    }
}
