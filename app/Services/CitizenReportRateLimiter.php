<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class CitizenReportRateLimiter
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 3600;

    public function key(User $user): string
    {
        return "citizen-reports:user:{$user->id}";
    }

    public function remaining(User $user): int
    {
        return RateLimiter::remaining($this->key($user), self::MAX_ATTEMPTS);
    }

    /**
     * Consume one hourly report slot or fail with HTTP 429.
     *
     * Must be called strictly AFTER request validation passes so invalid inputs never burn quota.
     */
    public function hitOrFail(User $user): void
    {
        $key = $this->key($user);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $retryAfter = max(1, RateLimiter::availableIn($key));

            throw new TooManyRequestsHttpException(
                $retryAfter,
                'Batas maksimal 5 laporan kondisi per jam telah tercapai. Silakan tunggu sebelum mengirim laporan baru.',
                null,
                0,
                [
                    'X-RateLimit-Limit' => (string) self::MAX_ATTEMPTS,
                    'X-RateLimit-Remaining' => '0',
                ]
            );
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);
    }
}
