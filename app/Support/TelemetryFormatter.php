<?php

namespace App\Support;

use Carbon\CarbonInterface;

class TelemetryFormatter
{
    public static function formatWib(?CarbonInterface $timestamp, string $format = 'd M Y, H:i'): string
    {
        if ($timestamp === null) {
            return '-';
        }

        return $timestamp->copy()->timezone('Asia/Jakarta')->format($format).' WIB';
    }

    public static function formatRelativeSync(?CarbonInterface $timestamp): string
    {
        if ($timestamp === null) {
            return 'Belum tersinkronisasi';
        }

        $minutes = (int) floor($timestamp->diffInMinutes(now()));

        if ($minutes < 1) {
            return 'Terakhir disinkronkan: Baru saja';
        }

        if ($minutes < 60) {
            return "Terakhir disinkronkan: {$minutes} menit lalu";
        }

        $hours = (int) floor($minutes / 60);
        if ($hours < 24) {
            return "Terakhir disinkronkan: {$hours} jam lalu";
        }

        return 'Terakhir disinkronkan: '.self::formatWib($timestamp, 'd M H:i');
    }

    public static function formatCompactSync(?CarbonInterface $timestamp): string
    {
        if ($timestamp === null) {
            return 'Belum sync';
        }

        $minutes = (int) floor($timestamp->diffInMinutes(now()));

        if ($minutes < 1) {
            return 'Sync baru saja';
        }

        if ($minutes < 60) {
            return "Sync {$minutes} mnt lalu";
        }

        $hours = (int) floor($minutes / 60);
        if ($hours < 24) {
            return "Sync {$hours} jam lalu";
        }

        return 'Sync '.$timestamp->copy()->timezone('Asia/Jakarta')->format('d/m H:i');
    }

    public static function formatLatitude(float $latitude): string
    {
        $hemisphere = $latitude < 0 ? 'LS' : 'LU';

        return number_format(abs($latitude), 2, '.', '').'° '.$hemisphere;
    }

    public static function formatLongitude(float $longitude): string
    {
        $hemisphere = $longitude >= 0 ? 'BT' : 'BB';

        return number_format(abs($longitude), 2, '.', '').'° '.$hemisphere;
    }

    public static function formatCoordinates(float $latitude, float $longitude): string
    {
        return self::formatLatitude($latitude).', '.self::formatLongitude($longitude);
    }

    /**
     * @return array{tier: string, bgClass: string, tintClass: string, hex: string}
     */
    public static function magnitudeStyle(float $magnitude): array
    {
        if ($magnitude >= 5.5) {
            return [
                'tier' => 'seismic',
                'bgClass' => 'bg-semantic-seismic text-white',
                'tintClass' => 'bg-semantic-seismic-tint text-semantic-seismic-ink border-semantic-seismic/40',
                'hex' => '#C93524',
            ];
        }

        if ($magnitude >= 4.5) {
            return [
                'tier' => 'nowcast',
                'bgClass' => 'bg-semantic-nowcast text-white',
                'tintClass' => 'bg-semantic-nowcast-bg text-semantic-nowcast-ink border-semantic-nowcast-border',
                'hex' => '#A8620B',
            ];
        }

        return [
            'tier' => 'verified',
            'bgClass' => 'bg-semantic-verified text-white',
            'tintClass' => 'bg-semantic-verified-tint text-semantic-verified-ink border-semantic-verified/40',
            'hex' => '#1B6B46',
        ];
    }
}
