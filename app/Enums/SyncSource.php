<?php

namespace App\Enums;

enum SyncSource: string
{
    case BmkgGempa = 'bmkg_gempa';
    case BmkgNowcast = 'bmkg_nowcast';
    case BmkgCuaca = 'bmkg_cuaca';

    public function label(): string
    {
        return match ($this) {
            self::BmkgGempa => 'BMKG Gempabumi',
            self::BmkgNowcast => 'BMKG Peringatan Dini',
            self::BmkgCuaca => 'BMKG Prakiraan Cuaca',
        };
    }
}
