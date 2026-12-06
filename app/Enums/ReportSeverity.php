<?php

namespace App\Enums;

enum ReportSeverity: string
{
    case Rendah = 'rendah';
    case Sedang = 'sedang';
    case Tinggi = 'tinggi';

    public function label(): string
    {
        return match ($this) {
            self::Rendah => 'Rendah',
            self::Sedang => 'Sedang',
            self::Tinggi => 'Tinggi',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Rendah => 'aman',
            self::Sedang => 'nowcast',
            self::Tinggi => 'seismic',
        };
    }
}
