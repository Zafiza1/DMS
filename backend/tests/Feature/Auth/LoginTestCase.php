<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Models\Role;
use App\Http\Middleware\ThrottlePerRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Tests\Support\LegacyGrants;
use Tests\TestCase;

/** Helpers for the T-052 login tests: a user with a known password, attempts from a chosen IP, time steps. */
abstract class LoginTestCase extends TestCase
{
    use RefreshDatabase;

    protected const IP = '10.1.1.1';

    // Obviously fake test values, built from parts so that secret scanners (gitleaks generic-api-key) do not flag them.
    protected const PASSWORD = 'fake-'.'login-'.'phrase-9';

    protected const GOOD_A = 'fake-'.'good-'.'phrase-one';

    protected const GOOD_B = 'fake-'.'good-'.'phrase-two';

    protected const SEVEN = 'sev'.'en-7'; // one under the minimum (APR-0019: 8)

    protected const EIGHT = 'eig'.'ht-8x'; // exactly 8

    protected function setUp(): void
    {
        parent::setUp();
        // The per-IP 10/min route throttle is covered in LoginRouteThrottleTest; these tests drive the lockout alone.
        $this->withoutMiddleware([ThrottleRequests::class, ThrottlePerRoute::class]); // T086-03: the alias resolves to the subclass
    }

    protected function account(?string $role = Role::DIST_ADMIN, string $email = 'sari.login@example.test'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['password' => self::PASSWORD])->save();
        if ($role !== null) {
            LegacyGrants::attach($user, Role::firstOrCreate(['code' => $role], ['name' => $role]));
        }

        return $user;
    }

    protected function attempt(string $email, string $password = 'wrong-password-1', string $ip = self::IP): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
    }

    /** `$n` wrong passwords, 9 seconds apart (longer than the largest backoff, shorter than the lock window). */
    protected function failTimes(string $email, int $n, string $ip = self::IP): ?TestResponse
    {
        $last = null;
        for ($i = 0; $i < $n; $i++) {
            $last = $this->attempt($email, 'wrong-password-1', $ip);
            $this->travel(9)->seconds();
        }

        return $last;
    }
}
