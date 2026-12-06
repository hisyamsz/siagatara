<?php

namespace App\Support;

use GuzzleHttp\Handler\StreamHandler;
use GuzzleHttp\HandlerStack;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class ExternalHttpClient
{
    public static function make(int $timeoutSeconds = 8, int $retryTimes = 2, int $retrySleepMs = 300): PendingRequest
    {
        $client = Http::timeout($timeoutSeconds)
            ->retry($retryTimes, $retrySleepMs, throw: false);

        // XAMPP bundles libcurl < 7.61.0 which fails modern TLS handshakes;
        // fall back to PHP's OpenSSL stream handler outside unit tests.
        if (! app()->runningUnitTests() && version_compare((string) (curl_version()['version'] ?? '0'), '7.61.0', '<')) {
            $client = $client->withOptions([
                'handler' => HandlerStack::create(new StreamHandler),
            ]);
        }

        return $client;
    }
}
