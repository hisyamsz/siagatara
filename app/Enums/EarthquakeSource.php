<?php

namespace App\Enums;

enum EarthquakeSource: string
{
    case Auto = 'auto';
    case Terkini = 'terkini';
    case Dirasakan = 'dirasakan';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Gempa Terbaru',
            self::Terkini => 'Gempa M >= 5,0',
            self::Dirasakan => 'Gempa Dirasakan',
        };
    }
}
