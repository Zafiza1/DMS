<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Auth\LoginThrottle;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * T-052 review F2: the check and the count are one step. Parallel requests all pass `ensureAvailable()` before any
 * failure is recorded; with reserve-on-check the later ones are refused without a single `recordFailure()` call.
 */
class LoginAtomicThrottleTest extends TestCase
{
    private function throttle(string $user = 'burst@example.test'): LoginThrottle
    {
        return LoginThrottle::for(LoginThrottle::SCOPE_WEB, $user, '10.9.9.9');
    }

    private function refused(LoginThrottle $t): bool
    {
        try {
            $t->ensureAvailable();

            return false;
        } catch (ApiProblem) {
            return true;
        }
    }

    public function test_backoff_applies_to_a_burst_before_any_failure_is_recorded(): void
    {
        Cache::flush();
        // Three requests are in flight (password check running, nothing recorded yet): the 4th must already wait.
        foreach ([1, 2, 3] as $i) {
            $this->assertFalse($this->refused($this->throttle()), "attempt $i passes");
        }
        $this->assertTrue($this->refused($this->throttle()), 'the 4th parallel attempt is refused');
    }

    public function test_only_the_attempt_limit_reaches_the_password_check_in_a_burst(): void
    {
        Cache::flush();
        $passed = 0;
        for ($i = 0; $i < 40; $i++) {
            $this->travel(9)->seconds(); // clears each backoff step, stays inside the 15 minute window
            if (! $this->refused($this->throttle())) {
                $passed++;
            }
        }
        $this->assertSame(LoginThrottle::MAX_FAILURES, $passed);
    }

    public function test_the_attempt_that_engages_the_lock_is_reported_once(): void
    {
        Cache::flush();
        $locks = 0;
        for ($i = 0; $i < 12; $i++) {
            $this->travel(9)->seconds();
            $t = $this->throttle();
            if (! $this->refused($t) && $t->recordFailure()) {
                $locks++;
            }
        }
        $this->assertSame(1, $locks);
    }

    public function test_success_releases_the_reservations(): void
    {
        Cache::flush();
        $this->throttle()->ensureAvailable();
        $this->throttle()->clear();
        $this->assertSame(0, $this->throttle()->secondsUntilAllowed());
        foreach ([1, 2, 3] as $i) {
            $this->assertFalse($this->refused($this->throttle()));
        }
    }

    public function test_per_account_ceiling_flags_once_across_many_ips(): void
    {
        Cache::flush();
        $flags = 0;
        for ($i = 1; $i <= LoginThrottle::ACCOUNT_SUSPECT_FAILURES + 20; $i++) {
            $t = LoginThrottle::for(LoginThrottle::SCOPE_WEB, 'Victim@Example.test', '10.8.'.intdiv($i, 250).'.'.($i % 250));
            $t->ensureAvailable();
            $t->recordFailure();
            if ($t->suspectedAttack()) {
                $flags++;
            }
        }
        $this->assertSame(1, $flags);
    }
}
