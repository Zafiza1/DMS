<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Assist\Http\Middleware\EnforceAssistToken;
use App\Domain\Identity\Auth\EnforcePasswordChange;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\DeliveryStatus\RequireErpStatusKey;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

/** QA-02, QA-03, SEC-T053-13, SEC-T053-14: `POST /auth/change-password` rules and `EnforcePasswordChange` coverage. */
class ChangePasswordTest extends AdminTestCase
{
    private const CURRENT = 'current-pass-1234';

    private const NEXT = 'another-long-pass-22';

    private function holder(?string $role = Role::SUPERVISOR, string $email = 'holder@example.test', bool $forced = false): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['password' => self::CURRENT, 'must_change_password' => $forced])->save();
        if ($role !== null) {
            $user->roles()->attach(Role::where('code', $role)->firstOrFail()->id);
        }

        return $user;
    }

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    private function change(User $user, array $body)
    {
        return $this->as($user)->postJson('/api/v1/auth/change-password', $body + ['current_password' => self::CURRENT]);
    }

    public function test_password_needs_eight_characters(): void
    {
        $user = $this->holder();
        $this->change($user, ['password' => 'seven-7'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check(self::CURRENT, $user->fresh()->password));
        $this->change($user, ['password' => 'eight-8x'])->assertOk(); // exactly 8 (APR-0019)
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $user = $this->holder();
        $this->change($user, ['password' => self::CURRENT])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check(self::CURRENT, $user->fresh()->password));
    }

    public function test_wrong_current_password_and_missing_fields_are_422(): void
    {
        $user = $this->holder();
        $this->change($user, ['password' => self::NEXT, 'current_password' => 'not-the-password'])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->as($user)->postJson('/api/v1/auth/change-password', [])->assertStatus(422)->assertJsonValidationErrors(['current_password', 'password']);
    }

    public function test_password_may_not_contain_the_email_address_or_a_long_local_part(): void
    {
        $user = $this->holder(email: 'rina.kusuma@example.test');
        $this->change($user, ['password' => 'xx-rina.kusuma@example.test-xx'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change($user, ['password' => 'XX-Rina.Kusuma-123456'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check(self::CURRENT, $user->fresh()->password));
        $this->change($user, ['password' => self::NEXT])->assertOk();
    }

    public function test_short_local_part_is_not_a_forbidden_substring_but_the_full_address_still_is(): void
    {
        // SEC-T053-13: one shared rule; a local part under four characters must not forbid ordinary passwords.
        $user = $this->holder(email: 'ab@example.test');
        $this->change($user, ['password' => 'xx-ab@example.test-xx'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->change($user, ['password' => 'abacus-long-pass-9'])->assertOk();

        $four = $this->holder(email: 'abcd@example.test');
        $this->change($four, ['password' => 'my-abcd-long-pass-9'])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_admin_routes_use_the_same_rule(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        // Local part "ab" is short: the password may contain it (create).
        $this->as($sa)->postJson('/api/v1/admin/users', ['name' => 'Ab', 'username' => 'ab.user', 'role' => 'dist_admin', 'email' => 'ab@example.test', 'password' => 'abacus-long-pass-9'])->assertCreated();
        $this->as($sa)->postJson('/api/v1/admin/users', ['name' => 'Abcd', 'username' => 'abcd', 'role' => 'dist_admin', 'email' => 'abcd@example.test', 'password' => 'my-abcd-long-pass-9'])->assertStatus(422)->assertJsonValidationErrors('password');
        $this->as($sa)->patchJson("/api/v1/admin/users/{$target->id}", ['password' => 'x-'.$target->email.'-xxxx'])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_inactive_user_cannot_change_the_password(): void
    {
        $user = $this->holder();
        $user->forceFill(['is_active' => false])->save();
        $this->change($user, ['password' => self::NEXT])->assertStatus(422)->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check(self::CURRENT, $user->fresh()->password));
    }

    public function test_current_token_stays_valid_and_every_other_token_is_revoked(): void
    {
        $user = $this->holder();
        $current = TokenIssuer::issueWeb($user, 'laptop')->plainTextToken;
        $other = TokenIssuer::issueWeb($user, 'phone')->plainTextToken;
        $field = TokenIssuer::issueField($user, 'device')->plainTextToken;
        $this->assertSame(3, $user->tokens()->count());

        $this->bearer($current)->postJson('/api/v1/auth/change-password', ['current_password' => self::CURRENT, 'password' => self::NEXT])->assertOk();

        $this->assertSame(1, $user->tokens()->count());
        $this->bearer($current)->getJson('/api/v1/auth/me')->assertOk();
        $this->bearer($other)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->bearer($field)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->assertTrue(Hash::check(self::NEXT, $user->fresh()->password));
        $this->assertTrue(AuditLog::where('action', 'user.password_changed')->where('entity_id', $user->id)->exists());
    }

    // SEC-T053-14 -----------------------------------------------------------------------------------------------

    public function test_forced_change_by_a_privileged_user_is_flagged_in_the_audit_and_notified(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $peer = $this->userWith(Role::MANAGER);
        $bystander = $this->userWith(Role::SUPERVISOR);
        $manager = $this->holder(Role::MANAGER, 'manager.one@example.test', forced: true);

        $token = TokenIssuer::issueWeb($manager)->plainTextToken;
        $this->bearer($token)->postJson('/api/v1/auth/change-password', ['current_password' => self::CURRENT, 'password' => self::NEXT])->assertOk();

        $audit = AuditLog::where('action', 'user.password_changed')->where('entity_id', $manager->id)->firstOrFail();
        $this->assertTrue($audit->after['forcedChange']);
        $this->assertTrue($audit->after['self']);
        foreach ([$sa, $peer, $manager] as $recipient) {
            $events = $recipient->notifications()->get();
            $this->assertSame(['user.forced_password_change_completed'], $events->pluck('data.event')->all());
            $this->assertSame($manager->id, $events->first()->data['targetUserId']);
        }
        $this->assertSame(0, $bystander->notifications()->count());
        $this->assertStringNotContainsString(self::NEXT, json_encode(AuditLog::all()->toArray()));
    }

    public function test_privileged_change_that_was_not_forced_and_forced_change_by_an_ordinary_user_stay_quiet(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $voluntary = $this->holder(Role::MANAGER, 'manager.two@example.test', forced: false);
        $this->change($voluntary, ['password' => self::NEXT])->assertOk();
        $ordinary = $this->holder(Role::SUPERVISOR, 'plain.user@example.test', forced: true);
        $this->change($ordinary, ['password' => self::NEXT])->assertOk();

        $this->assertSame(0, $sa->notifications()->count());
        foreach ([$voluntary, $ordinary] as $user) {
            $audit = AuditLog::where('action', 'user.password_changed')->where('entity_id', $user->id)->firstOrFail();
            $this->assertArrayNotHasKey('forcedChange', $audit->after);
        }
    }

    // QA-03 -----------------------------------------------------------------------------------------------------

    public function test_flagged_user_can_log_out_read_me_and_change_the_password_but_nothing_else(): void
    {
        $sa = $this->holder(Role::SUPER_ADMIN, 'flagged.sa@example.test', forced: true);
        $token = TokenIssuer::issueWeb($sa)->plainTextToken;

        $this->bearer($token)->getJson('/api/v1/admin/users')->assertStatus(403)->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');
        $this->bearer($token)->getJson('/api/v1/admin/roles')->assertStatus(403)->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');
        $this->bearer($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->bearer($token)->postJson('/api/v1/auth/logout')->assertOk();
        $this->assertSame(0, $sa->tokens()->count(), 'logout deleted the token');
    }

    public function test_every_authenticated_route_carries_enforce_password_change_except_the_three_exemptions(): void
    {
        $router = app('router');
        $exempt = ['api/v1/auth/logout', 'api/v1/auth/me', 'api/v1/auth/change-password', 'api/v1/field/change-password'];
        $missing = [];
        $leaking = [];
        $seen = 0;
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1/') || in_array($uri, ['api/v1/auth/login', 'api/v1/auth/field-login'], true)) {
                continue;
            }
            // Read by the ERP with its own key and no user (owner decision 2026-12-28): the key check is what must be there.
            if ($uri === 'api/v1/erp/delivery-status') {
                $this->assertContains(RequireErpStatusKey::class, $route->gatherMiddleware());

                continue;
            }
            // SECURITY-PLAN 4.6: `auth/field-assist` is public (Supervisor credentials checked fresh in the body); the two
            // `field/assist/*` routes carry EnforceAssistToken, which itself refuses (and deletes the token of) a user with must_change_password.
            if ($uri === 'api/v1/auth/field-assist') {
                continue;
            }
            if (str_starts_with($uri, 'api/v1/field/assist/')) {
                if (! in_array(EnforceAssistToken::class, $route->gatherMiddleware(), true)) {
                    $missing[] = $route->methods()[0].' '.$uri;
                }

                continue;
            }
            $seen++;
            $middleware = $router->resolveMiddleware($route->gatherMiddleware(), $route->excludedMiddleware());
            $has = in_array(EnforcePasswordChange::class, $middleware, true);
            if (in_array($uri, $exempt, true)) {
                $has && $leaking[] = $uri;
            } elseif (! $has) {
                $missing[] = $route->methods()[0].' '.$uri;
            }
        }
        $this->assertGreaterThan(50, $seen, 'the sweep must actually see the routes');
        $this->assertSame([], $missing, 'authenticated routes without EnforcePasswordChange (every /field/* route must carry it)');
        $this->assertSame([], $leaking, 'the three exemptions must not carry it');
    }
}
