<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Auth\LoginThrottle;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-052 review F4/F2: LoginThrottle on the production `database` cache store (locks, backoff, clear) on PostgreSQL. */
#[Group('pgsql')]
class LoginThrottleDatabaseCachePgTest extends PgTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');
    }

    private function t(): LoginThrottle
    {
        return LoginThrottle::for(LoginThrottle::SCOPE_WEB, 'pg-throttle@example.test', '10.7.7.7');
    }

    private function refused(): bool
    {
        try {
            $this->t()->ensureAvailable();

            return false;
        } catch (ApiProblem) {
            return true;
        }
    }

    public function test_reserve_backoff_lock_and_clear_on_the_database_store(): void
    {
        // The first backoff is 1 s: on a slow runner real time could pass it between two checks. Time moves only by travel().
        $this->freezeTime();
        $this->t()->clear();
        foreach ([1, 2, 3] as $i) {
            $this->assertFalse($this->refused(), "attempt $i");
        }
        $this->assertTrue($this->refused(), 'backoff after the 3rd reservation');

        $passed = 3;
        for ($i = 0; $i < 20; $i++) {
            $this->travel(9)->seconds();
            if (! $this->refused()) {
                $passed++;
            }
        }
        $this->assertSame(LoginThrottle::MAX_FAILURES, $passed, 'the lock engages at the limit');
        $this->assertGreaterThan(0, $this->t()->secondsUntilAllowed());

        $this->t()->clear();
        $this->assertSame(0, $this->t()->secondsUntilAllowed());
        $this->assertFalse($this->refused());
        $this->t()->clear();
    }
}
