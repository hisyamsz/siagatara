<?php

namespace App\Http\Resources;

use App\Models\Earthquake;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Earthquake
 */
class EarthquakeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_hash' => $this->event_hash,
            'occurred_at' => $this->occurred_at?->setTimezone(config('app.timezone'))->toIso8601String(),
            'magnitude' => $this->magnitude,
            'depth_km' => $this->depth_km,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'region' => $this->region,
            'potential' => $this->potential,
            'felt_mmi' => $this->felt_mmi,
            'source_type' => $this->source_type?->value,
            'synced_at' => $this->synced_at?->setTimezone(config('app.timezone'))->toIso8601String(),
            'verified_reports' => CitizenReportResource::collection($this->whenLoaded('citizenReports')),
        ];
    }
}
