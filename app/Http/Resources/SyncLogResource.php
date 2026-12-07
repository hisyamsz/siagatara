<?php

namespace App\Http\Resources;

use App\Models\SyncLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SyncLog
 */
class SyncLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source' => $this->source?->value,
            'source_label' => $this->source?->label(),
            'triggered_by' => $this->triggered_by?->value,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'records_synced' => $this->records_synced,
            'http_status' => $this->http_status,
            'duration_ms' => $this->duration_ms,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at?->setTimezone('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
