<?php

namespace App\Models;

use App\Enums\ReportCategory;
use App\Enums\ReportSeverity;
use App\Enums\ReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenReport extends Model
{
    protected $fillable = [
        'user_id',
        'earthquake_id',
        'weather_alert_id',
        'category',
        'severity',
        'location_name',
        'latitude',
        'longitude',
        'description',
        'status',
        'verified_by',
        'admin_note',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'category' => ReportCategory::class,
            'severity' => ReportSeverity::class,
            'status' => ReportStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function earthquake(): BelongsTo
    {
        return $this->belongsTo(Earthquake::class);
    }

    public function weatherAlert(): BelongsTo
    {
        return $this->belongsTo(WeatherAlert::class);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', ReportStatus::Verified->value);
    }
}
