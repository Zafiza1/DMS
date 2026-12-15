<?php

namespace Tests\Feature\Auth;

use App\Domain\Identity\Auth\LoginThrottle;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Hash;

/** T-052, PC-01, SR-49, ST-49: password rules, lockout, backoff and constant behaviour of `POST /auth/login`. */
class LoginHardeningTest extends LoginTestCase
{
    public function test_short_password_refused(): void
    {
        $user = $this->account();
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD, 'password' => self::ELEVEN])
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.field', 'password');
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD, 'password' => self::TWELVE])->assertOk();
    }

    public function test_denylist_refused(): void
    {
        $user = $this->account();
        foreach (['password12345', 'PASSWORD12345', 'Password!2026', 'qwertyuiop123', 'Rahasia202612'] as $weak) {
            $res = $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD, 'password' => $weak]);
            $res->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'PASSWORD_TOO_COMMON')
                ->assertJsonPath('error.details.0.message', 'Kata sandi terlalu umum, pilih kata sandi lain');
        }
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD, 'password' => self::GOOD_A])->assertOk();
    }

    public function test_wrong_login_text_is_indonesian_with_a_stable_code(): void
    {
        $this->account();
        $this->attempt('sari.login@example.test')->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.details.0.field', 'email')
            ->assertJsonPath('error.details.0.issue', 'INVALID_CREDENTIALS')
            ->assertJsonPath('error.details.0.message', 'E-mail atau kata sandi salah');
    }

    public function test_lock_after_10_failures(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 9);
        $tenth = $this->attempt('sari.login@example.test');
        $tenth->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED')->assertHeader('Retry-After', '900')
            ->assertJsonPath('error.details.0.retryAfterSeconds', 900);
        $this->travel(9)->seconds();

        // locked: even the right password is refused, and no token is made
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->travel(15)->minutes();
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk()->assertJsonStructure(['token']);
    }

    public function test_nine_failures_do_not_lock(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 9);
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk();
    }

    public function test_failures_older_than_15_minutes_do_not_count(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 6);
        $this->travel(16)->minutes();
        $this->failTimes('sari.login@example.test', 6);
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk();
    }

    public function test_other_ip_does_not_lock(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 10, '10.9.9.9');
        $this->attempt('sari.login@example.test', self::PASSWORD, '10.9.9.9')->assertStatus(429);
        $this->attempt('sari.login@example.test', self::PASSWORD, self::IP)->assertOk(); // the real owner, on their own address
    }

    public function test_other_username_on_the_same_ip_is_not_locked(): void
    {
        $this->account();
        $other = $this->account(Role::DIST_ADMIN, 'other.login@example.test');
        $this->failTimes('sari.login@example.test', 10);
        $this->attempt($other->email, self::PASSWORD)->assertOk();
    }

    public function test_lock_ignores_the_case_of_the_username(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 10);
        $this->attempt('SARI.Login@Example.test', self::PASSWORD)->assertStatus(429);
    }

    public function test_backoff_429(): void
    {
        $this->account();
        foreach ([1, 2] as $_) {
            $this->attempt('sari.login@example.test')->assertStatus(422);
        }
        $this->travel(9)->seconds(); // failures 1 and 2 carry no delay
        $this->attempt('sari.login@example.test')->assertStatus(422); // failure 3: next attempt waits 1 s
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertStatus(429)->assertHeader('Retry-After', '1')->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->travel(1)->seconds();
        $this->attempt('sari.login@example.test')->assertStatus(422); // failure 4: wait 2 s
        $this->travel(1)->seconds();
        $this->attempt('sari.login@example.test')->assertStatus(429)->assertHeader('Retry-After', '1');
        $this->travel(1)->seconds();
        $this->attempt('sari.login@example.test')->assertStatus(422); // failure 5: wait 4 s
        $this->attempt('sari.login@example.test')->assertStatus(429)->assertHeader('Retry-After', '4');
        $this->travel(4)->seconds();
        $this->attempt('sari.login@example.test')->assertStatus(422); // failure 6: wait 8 s
        $this->attempt('sari.login@example.test')->assertStatus(429)->assertHeader('Retry-After', '8');
        $this->travel(8)->seconds();
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk();
    }

    public function test_backoff_state_is_the_same_for_an_unknown_username(): void
    {
        $this->account();
        $this->failTimes('nobody.here@example.test', 3);
        $this->attempt('nobody.here@example.test')->assertStatus(422);
        $this->attempt('nobody.here@example.test')->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->travel(9)->seconds();
        $this->failTimes('nobody.here@example.test', 6);
        $this->attempt('nobody.here@example.test')->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
    }

    public function test_unknown_user_same_message(): void
    {
        $this->account();
        $inactive = $this->account(Role::DIST_ADMIN, 'gone.login@example.test');
        $inactive->forceFill(['is_active' => false])->save();

        $bodies = [];
        foreach ([['nobody.here@example.test', 'wrong-password-1'], ['sari.login@example.test', 'wrong-password-1'], ['gone.login@example.test', self::PASSWORD]] as [$email, $password]) {
            $res = $this->attempt($email, $password, '10.7.7.'.count($bodies));
            $res->assertStatus(422);
            $json = $res->json();
            unset($json['error']['correlationId']);
            $bodies[] = $json;
        }
        $this->assertSame($bodies[0], $bodies[1]);
        $this->assertSame($bodies[0], $bodies[2]);
    }

    public function test_unknown_and_inactive_users_cost_a_password_check_like_a_real_one(): void
    {
        $this->account();
        $inactive = $this->account(Role::DIST_ADMIN, 'gone.login@example.test');
        $inactive->forceFill(['is_active' => false])->save();
        $this->attempt('warm.up@example.test')->assertStatus(422); // makes and caches the dummy hash

        $counter = new CountingHasher(Hash::getFacadeRoot());
        Hash::swap($counter);
        foreach (['nobody.here@example.test', 'gone.login@example.test', 'sari.login@example.test'] as $i => $email) {
            $before = $counter->checks;
            $this->attempt($email, 'wrong-password-1', '10.6.6.'.$i)->assertStatus(422);
            $this->assertSame($before + 1, $counter->checks, $email);
        }
    }

    public function test_role_error_after_password_check(): void
    {
        $this->account(Role::DRIVER, 'sopir.login@example.test');

        // a wrong password on a field-only account looks exactly like any other wrong password
        $wrong = $this->attempt('sopir.login@example.test', 'wrong-password-1', '10.5.5.1');
        $wrong->assertStatus(422)->assertJsonPath('error.details.0.issue', 'INVALID_CREDENTIALS');

        // only a correct password reveals the role error
        $this->attempt('sopir.login@example.test', self::PASSWORD, '10.5.5.2')->assertStatus(403)
            ->assertJsonPath('error.code', 'FIELD_ONLY_ACCOUNT')->assertJsonPath('error.message', 'Akun ini hanya untuk aplikasi lapangan');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_success_clears_the_failure_count(): void
    {
        $this->account();
        $this->failTimes('sari.login@example.test', 8);
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk();
        $this->travel(9)->seconds();
        $this->failTimes('sari.login@example.test', 8);
        $this->attempt('sari.login@example.test', self::PASSWORD)->assertOk();
    }

    public function test_change_password_locks_after_10_wrong_current_passwords(): void
    {
        $user = $this->account();
        $body = ['current_password' => 'wrong-password-1', 'password' => self::GOOD_A];
        for ($i = 0; $i < 9; $i++) {
            $this->actingAs($user)->postJson('/api/v1/auth/change-password', $body)
                ->assertStatus(422)->assertJsonPath('error.details.0.field', 'current_password')
                ->assertJsonPath('error.details.0.issue', 'CURRENT_PASSWORD_WRONG')->assertJsonPath('error.details.0.message', 'Kata sandi saat ini salah');
            $this->travel(9)->seconds();
        }
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', $body)->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->travel(9)->seconds();
        $this->actingAs($user)->postJson('/api/v1/auth/change-password', ['current_password' => self::PASSWORD] + $body)->assertStatus(429);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_throttle_scopes_are_independent(): void
    {
        $web = LoginThrottle::for(LoginThrottle::SCOPE_WEB, 'a@example.test', '10.0.0.1');
        $field = LoginThrottle::for(LoginThrottle::SCOPE_FIELD, 'a@example.test', '10.0.0.1');
        for ($i = 0; $i < 10; $i++) {
            $this->travel(9)->seconds();
            $web->ensureAvailable(); // reserves the attempt (review F2), then the password check fails
            $web->recordFailure();
        }
        $this->assertGreaterThan(0, $web->secondsUntilAllowed());
        $this->assertSame(0, $field->secondsUntilAllowed());
    }
}
