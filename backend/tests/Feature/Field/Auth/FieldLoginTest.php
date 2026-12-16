<?php

namespace Tests\Feature\Field\Auth;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;

/** T-073 acceptance (API-SPEC 5.10, ADR-0006 D4, SR-42, SR-49). */
class FieldLoginTest extends FieldAuthTestCase
{
    public function test_token_ability_and_expiry(): void
    {
        $user = $this->driver();
        $this->travelTo(now()->startOfSecond());

        $res = $this->fieldLogin($user->email);

        $res->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role', Role::DRIVER)
            ->assertJsonPath('mustChangePassword', false)
            ->assertJsonStructure(['token', 'expiresAt', 'user' => ['id', 'name', 'role', 'crewMemberId']]);
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $token = PersonalAccessToken::findToken($res->json('token'));
        $this->assertSame(['field'], $token->abilities);
        $this->assertTrue($token->expires_at->equalTo(now()->addHours(24)), 'absolute 24 h, set per token');
        $this->assertSame(now()->addHours(24)->toIso8601String(), $res->json('expiresAt'));
        $this->assertSame(1, AuditLog::where('action', 'auth.field_login')->where('actor_user_id', $user->id)->count());
    }

    public function test_helper_logs_in_with_helper_role(): void
    {
        $helper = $this->driver(Role::HELPER, 'tono.helper@example.test');

        $this->fieldLogin($helper->email)->assertOk()->assertJsonPath('user.role', Role::HELPER);
    }

    public function test_device_bound(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);

        $this->assertSame(self::DEVICE, PersonalAccessToken::findToken($token)->device_id);
        $row = $this->deviceRow($user);
        $this->assertSame(PersonalAccessToken::findToken($token)->id, $row->token_id);
        $session = $this->api($token, 'GET', '/field/session');
        $this->assertStringContainsString('no-store', $session->headers->get('Cache-Control'));
        $session->assertOk()
            ->assertJsonPath('userId', $user->id)->assertJsonPath('deviceId', self::DEVICE)
            ->assertJsonStructure(['expiresAt', 'serverTime']);
        $this->api($token, 'GET', '/field/session', strtoupper(self::DEVICE))->assertOk(); // the id is a UUID: case does not matter
    }

    public function test_relogin_revokes_old(): void
    {
        $user = $this->driver();
        $first = $this->fieldToken($user);
        $other = $this->fieldToken($user, self::OTHER_DEVICE);
        $second = $this->fieldToken($user);

        $this->api($first, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->api($second, 'GET', '/field/session')->assertOk();
        $this->api($other, 'GET', '/field/session', self::OTHER_DEVICE)->assertOk(); // another device keeps its own token
        $this->assertSame(2, $user->tokens()->count());
        $this->assertSame(2, FieldDevice::where('user_id', $user->id)->count(), 'one register row per user and device');
        $this->assertSame(PersonalAccessToken::findToken($second)->id, $this->deviceRow($user)->token_id);
    }

    public function test_wrong_device_401_audited(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);

        $this->api($token, 'GET', '/field/session', self::OTHER_DEVICE)->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        Cache::flush(); // the audit row is limited to one per token per 5 minutes (F4)
        $this->api($token, 'GET', '/field/session', null)->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        Cache::flush();
        $this->api($token, 'GET', '/field/session', 'not-a-uuid')->assertStatus(401);

        $rows = AuditLog::where('action', 'auth.device_mismatch')->where('actor_user_id', $user->id)->orderBy('id')->get();
        $this->assertCount(3, $rows);
        $this->assertSame(self::DEVICE, $rows[0]->after['boundDeviceId']);
        $this->assertSame(self::OTHER_DEVICE, $rows[0]->after['sentDeviceId']);
        $this->assertSame('invalid', $rows[2]->after['sentDeviceId'], 'free text from the client is not stored');
        $this->api($token, 'GET', '/field/session')->assertOk(); // a mismatch does not revoke the token
    }

    public function test_password_checked_first(): void
    {
        $inactive = $this->driver(Role::DRIVER, 'off.driver@example.test');
        $inactive->forceFill(['is_active' => false])->save();
        $office = $this->account(Role::DIST_ADMIN, 'office.user@example.test');

        $unknown = $this->fieldLogin('nobody@example.test', 'wrong-password-1');
        $unknown->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
        foreach ([$inactive->email, $office->email] as $email) {
            $res = $this->fieldLogin($email, 'wrong-password-1');
            $res->assertStatus(401)->assertJsonPath('error.code', 'UNAUTHENTICATED');
            $this->assertSame($unknown->json('error.message'), $res->json('error.message'), 'one message for unknown and wrong password');
        }
        // Only a caller who proved the password hears about the account.
        $this->fieldLogin($inactive->email)->assertStatus(403)->assertJsonPath('error.code', 'ACCOUNT_INACTIVE');
        $this->assertSame(0, PersonalAccessToken::count());
        $failed = AuditLog::where('action', 'auth.login_failed')->get()->filter(fn ($r) => ($r->after['scope'] ?? null) === 'field');
        $this->assertCount(4, $failed, 'three wrong passwords and the inactive refusal are audited');
        $this->assertSame(['account_inactive'], $failed->pluck('after.reason')->filter()->values()->all());
    }

    public function test_role_not_allowed(): void
    {
        $office = $this->account(Role::DIST_ADMIN, 'office.user@example.test');
        $noCrew = $this->account(Role::DRIVER, 'nocrew.driver@example.test');
        $inactiveCrew = $this->driver(Role::DRIVER, 'leave.driver@example.test');
        CrewMember::where('user_id', $inactiveCrew->id)->update(['is_active' => false]);

        foreach ([$office, $noCrew, $inactiveCrew] as $user) {
            $this->fieldLogin($user->email)->assertStatus(403)->assertJsonPath('error.code', 'ROLE_NOT_ALLOWED_ON_FIELD');
        }
        $this->assertSame(0, PersonalAccessToken::count());
        $this->assertSame(0, FieldDevice::count());
    }

    public function test_throttle(): void
    {
        $user = $this->driver();
        for ($i = 0; $i < 10; $i++) {
            $this->fieldLogin($user->email, 'wrong-password-1');
            $this->travel(9)->seconds();
        }

        $locked = $this->fieldLogin($user->email); // the right password does not help while locked
        $locked->assertStatus(429)->assertJsonPath('error.code', 'RATE_LIMITED');
        $this->assertNotNull($locked->headers->get('Retry-After'));
        $this->assertSame(1, AuditLog::where('action', 'auth.locked')->count());

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])
            ->assertStatus(403)->assertJsonPath('error.code', 'FIELD_ONLY_ACCOUNT'); // the web scope is separate (and a field-only user is refused there)
        $this->fieldLogin($user->email, self::PASSWORD, self::DEVICE, [], [], '10.9.9.9')->assertOk(); // another IP is not locked
    }

    public function test_validation_failures_are_422(): void
    {
        $this->fieldLogin('a@example.test', self::PASSWORD, 'not-a-uuid')->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->fieldLogin('a@example.test', self::PASSWORD, null)->assertStatus(422);
    }

    public function test_field_token_is_refused_on_office_routes_and_web_token_on_field_routes(): void
    {
        $user = $this->driver();
        $field = $this->fieldToken($user);
        [, $web] = $this->webToken();

        $this->api($field, 'GET', '/requests')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
        $this->api($field, 'GET', '/auth/me')->assertOk();
        $this->api($web, 'GET', '/field/session')->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
        $wild = $user->createToken('legacy', ['*'], now()->addHour())->plainTextToken;
        $this->api($wild, 'GET', '/field/session')->assertStatus(403);
    }

    public function test_expired_token_is_session_expired(): void
    {
        $token = $this->fieldToken($this->driver());

        $this->travel(25)->hours();

        $this->api($token, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
    }

    public function test_logout_revokes_the_field_token(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);

        $this->api($token, 'POST', '/auth/logout', null)->assertOk();

        $this->api($token, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_must_change_password_is_reported_and_enforced_on_field_routes(): void
    {
        $user = $this->driver();
        $user->forceFill(['must_change_password' => true])->save();

        $res = $this->fieldLogin($user->email);

        $res->assertOk()->assertJsonPath('mustChangePassword', true);
        $this->api($res->json('token'), 'GET', '/field/session')->assertStatus(403)->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');
    }

    public function test_deactivation_ends_the_session(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        $user->forceFill(['is_active' => false])->save();

        $this->api($token, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
    }
}
