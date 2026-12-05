<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PopularLocation extends Model
{
    protected $fillable = [
        'label',
        'adm4_code',
        'province',
        'regency',
        'district',
        'village',
        'latitude',
        'longitude',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sort_order' => 'integer',
        ];
    }
}
