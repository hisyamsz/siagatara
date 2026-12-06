<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PopularLocation extends Model
{
    /**
     * @var list<string>
     */
    public const JABODETABEK_ADM4_CODES = [
        '31.71.03.1001', // Jakarta Pusat
        '32.71.03.1001', // Bogor
        '32.76.01.1006', // Depok
        '36.71.01.1001', // Tangerang
        '32.75.01.1001', // Bekasi
    ];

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
