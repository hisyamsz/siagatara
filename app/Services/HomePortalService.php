<?php

namespace App\Services;

use App\Http\Requests\Public\WeatherExplorerRequest;
use App\Models\CitizenReport;
use App\Models\Earthquake;
use App\Models\PopularLocation;
use App\Models\User;
use App\Support\TelemetryFormatter;

class HomePortalService
{
    /**
     * @return array{adm4: string, label: string, sublabel: string}
     */
    public function resolveQuickWeatherTarget(?User $user): array
    {
        $watched = $user?->watchedLocations()->orderBy('id')->first();

        if ($watched !== null) {
            return [
                'adm4' => $watched->adm4_code,
                'label' => $watched->label ?: $watched->village,
                'sublabel' => trim($watched->district.', '.$watched->province, ', '),
            ];
        }

        $popular = PopularLocation::query()->orderBy('sort_order')->first();

        if ($popular !== null) {
            return [
                'adm4' => $popular->adm4_code,
                'label' => $popular->label,
                'sublabel' => $popular->province,
            ];
        }

        return [
            'adm4' => WeatherExplorerRequest::DEFAULT_ADM4,
            'label' => 'Jakarta Pusat',
            'sublabel' => 'DKI Jakarta',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildMapEarthquakesPayload(): array
    {
        return Earthquake::query()
            ->withCount([
                'citizenReports as verified_reports_count' => fn ($query) => $query->verified(),
            ])
            ->orderByDesc('occurred_at')
            ->limit(30)
            ->get()
            ->map(fn (Earthquake $earthquake): array => [
                'id' => $earthquake->id,
                'magnitude' => (float) $earthquake->magnitude,
                'depth_km' => $earthquake->depth_km,
                'latitude' => (float) $earthquake->latitude,
                'longitude' => (float) $earthquake->longitude,
                'region' => $earthquake->region,
                'occurred_at_wib' => TelemetryFormatter::formatWib($earthquake->occurred_at, 'd M Y, H:i'),
                'tsunami_potential' => $earthquake->potential,
                'felt_mmi' => $earthquake->felt_mmi,
                'source_type' => $earthquake->source_type->value,
                'verified_reports_count' => (int) ($earthquake->verified_reports_count ?? 0),
                'detail_url' => route('earthquakes.show', $earthquake),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildMapReportsPayload(): array
    {
        return CitizenReport::query()
            ->verified()
            ->orderByDesc('verified_at')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (CitizenReport $report): array => [
                'id' => $report->id,
                'category' => $report->category->value,
                'category_label' => $report->category->label(),
                'severity' => $report->severity->value,
                'severity_label' => $report->severity->label(),
                'location_name' => $report->location_name,
                'description' => $report->description,
                'latitude' => (float) $report->latitude,
                'longitude' => (float) $report->longitude,
                'timestamp_wib' => TelemetryFormatter::formatWib($report->verified_at ?? $report->created_at, 'd M Y, H:i'),
            ])
            ->values()
            ->all();
    }
}
