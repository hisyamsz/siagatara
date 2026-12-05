<?php

namespace App\Http\Resources;

use App\Models\WeatherAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WeatherAlert
 */
class WeatherAlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'alert_hash' => $this->alert_hash,
            'title' => $this->title,
            'province' => $this->province,
            'description' => $this->description,
            'source_url' => $this->source_url,
            'published_at' => $this->published_at?->setTimezone(config('app.timezone'))->toIso8601String(),
            'is_active' => $this->is_active,
            'synced_at' => $this->synced_at?->setTimezone(config('app.timezone'))->toIso8601String(),
        ];
    }
}
