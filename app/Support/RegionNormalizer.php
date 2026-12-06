<?php

namespace App\Support;

class RegionNormalizer
{
    /**
     * Map BMKG RSS short province names to canonical wilayah.id province names.
     *
     * @var array<string, string>
     */
    private const PROVINCE_ALIASES = [
        'jakarta' => 'DKI Jakarta',
        'dki jakarta' => 'DKI Jakarta',
        'yogyakarta' => 'Daerah Istimewa Yogyakarta',
        'di yogyakarta' => 'Daerah Istimewa Yogyakarta',
        'diy' => 'Daerah Istimewa Yogyakarta',
        'bangka belitung' => 'Kepulauan Bangka Belitung',
        'kep. bangka belitung' => 'Kepulauan Bangka Belitung',
        'kep. riau' => 'Kepulauan Riau',
        'nanggroe aceh darussalam' => 'Aceh',
        'nad' => 'Aceh',
    ];

    public static function normalizeProvince(?string $province): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $province) ?? '');

        if ($clean === '') {
            return '';
        }

        $lookup = mb_strtolower($clean);

        return self::PROVINCE_ALIASES[$lookup] ?? $clean;
    }

    public static function provinceKey(?string $province): string
    {
        return mb_strtolower(self::normalizeProvince($province));
    }

    public static function stripAdministrativePrefix(?string $name): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', (string) $name) ?? '');

        if ($clean === '') {
            return '';
        }

        $stripped = preg_replace('/^(kabupaten|kab\.?|kota\s+adm\.?|kota\s+administrasi|kota|kecamatan|kec\.?)\s+/iu', '', $clean);

        return trim((string) $stripped);
    }

    public static function containsSubRegion(string $description, ?string $term): bool
    {
        $cleanTerm = self::stripAdministrativePrefix($term);

        if ($cleanTerm === '' || mb_strlen($cleanTerm) < 3) {
            return false;
        }

        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($cleanTerm, '/').'(?![\p{L}\p{N}])/iu';

        return preg_match($pattern, $description) === 1;
    }

    public static function hasEnumeratedSubRegions(string $description): bool
    {
        return preg_match('/(?<![\p{L}\p{N}])(kab\.?|kabupaten|kota\s+adm\.?|kota|kec\.?|kecamatan)(?![\p{L}\p{N}])/iu', $description) === 1;
    }
}
