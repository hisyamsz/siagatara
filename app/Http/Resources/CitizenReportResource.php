<?php

namespace App\Http\Resources;

use App\Models\CitizenReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CitizenReport
 */
class CitizenReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category' => $this->category?->value,
            'category_label' => $this->category?->label(),
            'severity' => $this->severity?->value,
            'severity_label' => $this->severity?->label(),
            'location_name' => $this->location_name,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'description' => $this->description,
            'status' => $this->status?->value,
            'earthquake_id' => $this->earthquake_id,
            'weather_alert_id' => $this->weather_alert_id,
            'reporter_name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'verified_at' => $this->verified_at?->setTimezone(config('app.timezone'))->toIso8601String(),
            'created_at' => $this->created_at?->setTimezone(config('app.timezone'))->toIso8601String(),
        ];
    }
}
