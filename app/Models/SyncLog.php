<?php

namespace App\Models;

use App\Enums\SyncSource;
use App\Enums\SyncStatus;
use App\Enums\SyncTrigger;
use Illuminate\Database\Eloquent\Model;

class SyncLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'source',
        'triggered_by',
        'status',
        'records_synced',
        'http_status',
        'duration_ms',
        'error_message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'source' => SyncSource::class,
            'triggered_by' => SyncTrigger::class,
            'status' => SyncStatus::class,
            'records_synced' => 'integer',
            'http_status' => 'integer',
            'duration_ms' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
