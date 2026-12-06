<?php

use App\Services\WeatherForecastService;

test('substitutes broken BMKG hujan sedang-am.svg with local valid SVG fallback on normalize and cache read', function () {
    $service = new WeatherForecastService;

    $normalized = $service->normalize([
        'lokasi' => [
            'adm4' => '32.71.03.1001',
            'provinsi' => 'Jawa Barat',
            'kotkab' => 'Kota Bogor',
            'kecamatan' => 'Bogor Tengah',
            'desa' => 'Gudang',
            'lat' => -6.607,
            'lon' => 106.799,
            'timezone' => 'Asia/Jakarta',
        ],
        'data' => [
            [
                'cuaca' => [
                    [
                        [
                            'local_datetime' => now('Asia/Jakarta')->format('Y-m-d H:00:00'),
                            'utc_datetime' => now('UTC')->format('Y-m-d H:00:00'),
                            't' => 26,
                            'hu' => 85,
                            'ws' => 8,
                            'wd' => 'SW',
                            'tcc' => 90,
                            'tp' => 6.2,
                            'weather_desc' => 'Hujan Sedang',
                            'image' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/hujan sedang-am.svg',
                        ],
                    ],
                ],
            ],
        ],
    ]);

    expect($normalized)->not->toBeNull()
        ->and($normalized['current']['icon_url'])->toBe('/images/weather/hujan-sedang-am.svg')
        ->and($normalized['days'][0]['dominant_icon_url'])->toBe('/images/weather/hujan-sedang-am.svg');

    // Already-cached payloads with the broken upstream URL are also repaired on read
    $repaired = $service->withDynamicCurrentSlot([
        'current' => [
            'icon_url' => 'https://api-apps.bmkg.go.id/storage/icon/cuaca/hujan%20sedang-am.svg',
        ],
        'days' => [],
    ]);

    expect($repaired['current']['icon_url'])->toBe('/images/weather/hujan-sedang-am.svg');
});
