<?php

namespace App\Services;

use App\Enums\ExternalFetchStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class RegionProxyService
{
    private const BASE_URL = 'https://wilayah.id/api';

    private const FRESH_TTL_SECONDS = 86400;

    private const STALE_TTL_SECONDS = 2592000;

    /**
     * @return array{status: ExternalFetchStatus, data: list<array{code: string, name: string}>|null}
     */
    public function fetchRegions(string $level, string $parent = ''): array
    {
        $cacheSuffix = $level === 'provinces' ? 'provinces' : "{$level}:{$parent}";
        $freshKey = "regions:fresh:{$cacheSuffix}";
        $staleKey = "regions:stale:{$cacheSuffix}";

        $cached = Cache::get($freshKey);
        if (is_array($cached)) {
            return ['status' => ExternalFetchStatus::Ok, 'data' => $cached];
        }

        $url = $level === 'provinces'
            ? self::BASE_URL.'/provinces.json'
            : self::BASE_URL."/{$level}/{$parent}.json";

        try {
            $response = Http::timeout(8)
                ->retry(2, 300, throw: false)
                ->acceptJson()
                ->get($url);

            if ($response->status() === 404) {
                return ['status' => ExternalFetchStatus::NotFound, 'data' => null];
            }

            $rawItems = $response->successful() ? $response->json('data') : null;
            if (! is_array($rawItems)) {
                return $this->staleFallback($staleKey);
            }

            $regions = $this->normalizeRegions($rawItems);
            Cache::put($freshKey, $regions, self::FRESH_TTL_SECONDS);
            Cache::put($staleKey, $regions, self::STALE_TTL_SECONDS);

            return ['status' => ExternalFetchStatus::Ok, 'data' => $regions];
        } catch (Throwable) {
            return $this->staleFallback($staleKey);
        }
    }

    /**
     * @param  array<int, mixed>  $rawItems
     * @return list<array{code: string, name: string}>
     */
    private function normalizeRegions(array $rawItems): array
    {
        $regions = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $regions[] = [
                'code' => trim((string) ($item['code'] ?? '')),
                'name' => trim((string) ($item['name'] ?? '')),
            ];
        }

        return $regions;
    }

    /**
     * @return array{status: ExternalFetchStatus, data: list<array{code: string, name: string}>|null}
     */
    private function staleFallback(string $staleKey): array
    {
        $stale = Cache::get($staleKey);

        if (is_array($stale)) {
            return ['status' => ExternalFetchStatus::Stale, 'data' => $stale];
        }

        return ['status' => ExternalFetchStatus::Unavailable, 'data' => null];
    }
}
