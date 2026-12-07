<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthAttemptLimiter
{
    private const MAX_IP_FAILURES = 30;

    private const MAX_IDENTITY_FAILURES = 5;

    private const DECAY_SECONDS = 900;

    public function ensureAllowed(Request $request, string $purpose, string $identifier): void
    {
        foreach ($this->keys($request, $purpose, $identifier) as [$key, $maximum]) {
            if (! RateLimiter::tooManyAttempts($key, $maximum)) {
                continue;
            }

            throw new TooManyRequestsHttpException(
                max(1, RateLimiter::availableIn($key)),
                'تعداد تلاش‌های ناموفق زیاد است. لطفاً بعداً دوباره تلاش کنید.'
            );
        }
    }

    public function failed(Request $request, string $purpose, string $identifier): void
    {
        foreach ($this->keys($request, $purpose, $identifier) as [$key]) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }
    }

    public function succeeded(string $purpose, string $identifier): void
    {
        RateLimiter::clear($this->identityKey($purpose, $identifier));
    }

    /** @return array<int, array{0: string, 1: int}> */
    private function keys(Request $request, string $purpose, string $identifier): array
    {
        $purposeHash = hash('sha256', $purpose);
        $ip = (string) ($request->ip() ?: 'unknown');

        return [
            ['auth.fail.'.$purposeHash.'.ip.'.hash('sha256', $ip), self::MAX_IP_FAILURES],
            [$this->identityKey($purpose, $identifier), self::MAX_IDENTITY_FAILURES],
        ];
    }

    private function identityKey(string $purpose, string $identifier): string
    {
        $normalizedIdentifier = strtr(trim($identifier), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $normalized = preg_replace('/\D+/', '', $normalizedIdentifier) ?: strtolower($normalizedIdentifier);

        return 'auth.fail.'.hash('sha256', $purpose).'.identity.'.hash('sha256', $normalized);
    }
}
