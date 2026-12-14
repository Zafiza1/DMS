<?php

namespace App\Domain\Identity\Auth;

use App\Support\Errors\ApiProblem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login lockout and backoff (PC-01, SR-49, SECURITY-PLAN 4.1).
 *
 *  - Key: scope + username + client IP together, never the username alone, so an attacker on another IP cannot lock
 *    a driver out of their own phone. The key is an HMAC (app key), so a cache dump holds neither e-mail nor IP.
 *  - 10 failures inside 15 minutes lock the key for 15 minutes (`auth.locked` is audited once).
 *  - Backoff: after the 3rd, 4th, 5th and later failure the next attempt must wait 1, 2, 4, then 8 seconds.
 *  - A locked or waiting key answers 429 `RATE_LIMITED` with `Retry-After` BEFORE the password is checked, and the
 *    answer depends only on the key, never on whether the account exists (no enumeration).
 *  - A success clears the key.
 *
 * A trip in progress is never blocked: this class is only called from the password-login handlers. It does not
 * revoke or suspend any token, and no middleware calls it, so a token already issued keeps working while its owner's
 * key is locked (ST-85). Field login (T-073, `POST /auth/field-login`) must use scope `field`: a lock on the web
 * login of the same user and IP then does not stop the field login, and the reverse. Counters live in the Laravel
 * cache (the `array` store in tests, the configured store in production); no table.
 */
final class LoginThrottle
{
    public const SCOPE_WEB = 'web';

    public const SCOPE_FIELD = 'field';

    public const SCOPE_PASSWORD_CHANGE = 'password-change';

    public const MAX_FAILURES = 10;

    public const WINDOW_SECONDS = 900;

    public const LOCK_SECONDS = 900;

    /** Seconds to wait after the Nth failure (index = failures - 3); the last value repeats. */
    private const BACKOFF = [1, 2, 4, 8];

    private function __construct(private readonly string $key) {}

    public static function for(string $scope, string $username, ?string $ip): self
    {
        $name = mb_strtolower(trim($username));

        return new self('login-throttle:'.$scope.':'.hash_hmac('sha256', $name."\0".($ip ?? ''), (string) config('app.key')));
    }

    /** @throws ApiProblem 429 while locked or inside the backoff delay */
    public function ensureAvailable(): void
    {
        $wait = $this->secondsUntilAllowed();
        if ($wait > 0) {
            throw self::tooMany($wait);
        }
    }

    public function secondsUntilAllowed(): int
    {
        $now = Carbon::now()->getTimestamp();
        $until = max((int) Cache::get($this->key.':lock', 0), (int) Cache::get($this->key.':next', 0));

        return max(0, $until - $now);
    }

    public function failures(): int
    {
        return RateLimiter::attempts($this->key.':fail');
    }

    /** Count a failure; returns `true` when this failure engaged the lock. */
    public function recordFailure(): bool
    {
        $failures = RateLimiter::hit($this->key.':fail', self::WINDOW_SECONDS);
        $now = Carbon::now()->getTimestamp();

        if ($failures >= self::MAX_FAILURES) {
            Cache::put($this->key.':lock', $now + self::LOCK_SECONDS, self::LOCK_SECONDS);
            RateLimiter::clear($this->key.':fail');
            Cache::forget($this->key.':next');

            return true;
        }
        if ($failures >= 3) {
            $delay = self::BACKOFF[min($failures - 3, count(self::BACKOFF) - 1)];
            Cache::put($this->key.':next', $now + $delay, $delay);
        }

        return false;
    }

    public function clear(): void
    {
        RateLimiter::clear($this->key.':fail');
        Cache::forget($this->key.':next');
        Cache::forget($this->key.':lock');
    }

    public static function tooMany(int $seconds): ApiProblem
    {
        $seconds = max(1, $seconds);

        return ApiProblem::of('RATE_LIMITED', ['n' => $seconds], [['issue' => 'RATE_LIMITED', 'retryAfterSeconds' => $seconds]], headers: ['Retry-After' => (string) $seconds]);
    }
}
