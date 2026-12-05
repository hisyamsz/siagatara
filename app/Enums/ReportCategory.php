<?php

namespace App\Enums;

enum ReportCategory: string
{
    case Gempa = 'gempa';
    case Banjir = 'banjir';
    case AnginKencang = 'angin_kencang';
    case HujanEkstrem = 'hujan_ekstrem';
    case Longsor = 'longsor';

    public function label(): string
    {
        return match ($this) {
            self::Gempa => 'Gempa Bumi',
            self::Banjir => 'Banjir',
            self::AnginKencang => 'Angin Kencang',
            self::HujanEkstrem => 'Hujan Ekstrem',
            self::Longsor => 'Tanah Longsor',
        };
    }
}
