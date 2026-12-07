<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Profile\StoreApiTokenRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

#[Group('Autentikasi')]
class AuthController extends Controller
{
    /**
     * Masuk menggunakan email dan kata sandi untuk mendapatkan token Bearer Sanctum.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $throttleKey = $request->throttleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = max(1, RateLimiter::availableIn($throttleKey));

            return response()->json([
                'message' => trans('auth.throttle', ['seconds' => $seconds]),
            ], 429, [
                'Retry-After' => (string) $seconds,
            ]);
        }

        $user = $this->attemptAuthenticate($request, $throttleKey);
        RateLimiter::clear($throttleKey);

        $this->pruneExcessTokens($user);
        $deviceName = $request->resolvedDeviceName();
        $newToken = $user->createToken($deviceName);

        return response()->json([
            'token' => $newToken->plainTextToken,
            'token_type' => 'Bearer',
            'device_name' => $deviceName,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ],
        ]);
    }

    /**
     * Keluar dan cabut token Bearer Sanctum yang sedang digunakan saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Sesi API berhasil diakhiri dan token saat ini telah dicabut.',
        ]);
    }

    private function attemptAuthenticate(LoginRequest $request, string $throttleKey): User
    {
        $email = (string) $request->validated('email');
        $password = (string) $request->validated('password');
        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => [trans('auth.failed')],
            ]);
        }

        return $user;
    }

    private function pruneExcessTokens(User $user): void
    {
        $maxAllowedBeforeIssue = StoreApiTokenRequest::MAX_TOKENS_PER_USER - 1;
        $activeCount = $user->tokens()->count();

        if ($activeCount <= $maxAllowedBeforeIssue) {
            return;
        }

        $excessCount = $activeCount - $maxAllowedBeforeIssue;

        $oldestIds = $user->tokens()
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit($excessCount)
            ->pluck('id');

        if ($oldestIds->isNotEmpty()) {
            $user->tokens()->whereIn('id', $oldestIds)->delete();
        }
    }
}
