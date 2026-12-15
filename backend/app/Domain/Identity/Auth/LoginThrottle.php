<?php

namespace App\Domain\Identity\Auth;

use App\Support\Errors\ApiProblem;
use Illuminate\Contracts\Cache\LockTimeoutException;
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
 *
 * Atomicity (T-052 review F2): `ensureAvailable()` is check AND reserve. Under a short cache lock it checks the
 * lock/backoff, then counts the attempt before the (slow) password check; the lock or backoff that attempt earns is
 * written in the same critical section. N parallel requests therefore cannot all pass the check: at most one gets
 * through per backoff step and no more than MAX_FAILURES reach the password check per window. `clear()` on success
 * removes the reservation. `recordFailure()` only reports what the reservation already decided.
 *
 * Never call this class inside `DB::transaction` (review F4): the `database` cache store inserts then catches, and a
 * failed insert aborts an open PostgreSQL transaction (25P02). `php artisan cache:clear` unlocks everyone.
 *
 * Per-account ceiling (review F3): failures per username across ALL IPs are counted for ACCOUNT_WINDOW_SECONDS; when
 * they reach ACCOUNT_SUSPECT_FAILURES, `suspectedAttack()` is true exactly once per window. Nothing is locked.
 */
final class LoginThrottle
{
    public const SCOPE_WEB = 'web';

    public const SCOPE_FIELD = 'field';

    public const SCOPE_PASSWORD_CHANGE = 'password-change';

    public const MAX_FAILURES = 10;

    public const WINDOW_SECONDS = 900;

    public const LOCK_SECONDS = 900;

    public const ACCOUNT_SUSPECT_FAILURES = 100;

    public const ACCOUNT_WINDOW_SECONDS = 3600;

    /** Seconds to wait after the Nth failure (index = failures - 3); the last value repeats. */
    private const BACKOFF = [1, 2, 4, 8];

    private int $reserved = 0;

    private bool $suspected = false;

    private function __construct(private readonly string $key, private readonly string $accountKey) {}

    public static function for(string $scope, string $username, ?string $ip): self
    {
        $name = mb_strtolower(trim($username));

        $appKey = (string) config('app.key');

        return new self(
            'login-throttle:'.$scope.':'.hash_hmac('sha256', $name."\0".($ip ?? ''), $appKey),
            'login-throttle-account:'.$scope.':'.hash_hmac('sha256', $name, $appKey),
        );
    }

    /**
     * Check and reserve one attempt atomically (see class docblock).
     *
     * @throws ApiProblem 429 while locked or inside the backoff delay (also when the critical section is busy: fail closed)
     */
    public function ensureAvailable(): void
    {
        try {
            $wait = Cache::lock($this->key.':mutex', 5)->block(3, fn () => $this->checkAndReserve());
        } catch (LockTimeoutException) {
            throw self::tooMany(1);
        }
        if ($wait > 0) {
            throw self::tooMany($wait);
        }
    }

    /** @return int seconds to wait; 0 when this attempt was reserved */
    private function checkAndReserve(): int
    {
        $wait = $this->secondsUntilAllowed();
        if ($wait > 0) {
            return $wait;
        }

        $this->reserved = RateLimiter::hit($this->key.':fail', self::WINDOW_SECONDS);
        $now = Carbon::now()->getTimestamp();
        if ($this->reserved >= self::MAX_FAILURES) {
            Cache::put($this->key.':lock', $now + self::LOCK_SECONDS, self::LOCK_SECONDS);
            RateLimiter::clear($this->key.':fail');
            Cache::forget($this->key.':next');
        } elseif ($this->reserved >= 3) {
            $delay = self::BACKOFF[min($this->reserved - 3, count(self::BACKOFF) - 1)];
            Cache::put($this->key.':next', $now + $delay, $delay);
        }

        return 0;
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

    /** The reserved attempt failed; returns `true` when it was the one that engaged the lock. */
    public function recordFailure(): bool
    {
        $this->suspected = RateLimiter::hit($this->accountKey, self::ACCOUNT_WINDOW_SECONDS) === self::ACCOUNT_SUSPECT_FAILURES;

        return $this->reserved >= self::MAX_FAILURES;
    }

    /** `true` when the last recorded failure took this account over the all-IP ceiling (once per window). */
    public function suspectedAttack(): bool
    {
        return $this->suspected;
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
