<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ThrottlesLogins
{
    protected int $maxLoginAttempts = 5;

    protected function loginThrottleKey(Request $request, string $identity): string
    {
        return Str::transliterate(Str::lower($identity) . '|' . $request->ip());
    }

    protected function ensureNotRateLimited(Request $request, string $identity, string $field): void
    {
        $key = $this->loginThrottleKey($request, $identity);

        if (!RateLimiter::tooManyAttempts($key, $this->maxLoginAttempts)) {
            return;
        }

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            $field => "Too many sign-in attempts. Please try again in {$seconds} seconds.",
        ]);
    }

    protected function hitLoginThrottle(Request $request, string $identity): void
    {
        RateLimiter::hit($this->loginThrottleKey($request, $identity), 60);
    }

    protected function clearLoginThrottle(Request $request, string $identity): void
    {
        RateLimiter::clear($this->loginThrottleKey($request, $identity));
    }
}
