<?php

namespace Tests\Feature\Field\Auth;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Auth\Services\FieldDeviceService;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Support\Errors\ApiProblem;

/** T-073 security review F1-F9 and recommendation 4. */
class FieldHardeningTest extends FieldAuthTestCase
{
    public function test_f1_issue_refuses_a_device_revoked_meanwhile_and_the_middleware_ends_a_token_on_a_revoked_device(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        [, $sv] = $this->webToken();
        $this->api($sv, 'POST', '/admin/field-devices/'.$this->deviceRow($user)->id.'/revoke', null)->assertOk();

        // The pre-check in the controller passed, the revoke committed, then issue() runs: it must re-check under the lock.
        try {
            app(FieldDeviceService::class)->issue($user, self::DEVICE, 'x');
            $this->fail('issue() must refuse a revoked device');
        } catch (ApiProblem $e) {
            $this->assertSame('DEVICE_REVOKED', $e->errorCode);
        }
        $this->assertSame(0, $user->tokens()->count());

        // Defence in depth: a token that exists for a revoked device (any other path) is deleted on first use.
        $stray = $user->createToken('stray', ['field'], now()->addHour());
        $stray->accessToken->forceFill(['device_id' => self::DEVICE])->save();
        $this->api($stray->plainTextToken, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->assertSame(0, $user->tokens()->count());
        $this->assertNotEmpty($token);
    }

    public function test_f2_crew_deactivation_or_role_loss_ends_the_session(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        CrewMember::where('user_id', $user->id)->update(['is_active' => false]);

        $this->api($token, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->assertSame(0, $user->tokens()->count());

        $second = $this->driver(Role::HELPER, 'second.helper@example.test');
        $t2 = $this->fieldToken($second);
        $second->roles()->detach();
        $this->api($t2, 'GET', '/field/session')->assertStatus(401);
    }

    public function test_f3_a_non_token_session_is_refused_on_field_routes(): void
    {
        $user = $this->driver();
        $this->actingAs($user, 'sanctum');

        $this->withHeader('X-Device-Id', self::DEVICE)->getJson('/api/v1/field/session')->assertStatus(401);
    }

    public function test_f4_device_mismatch_audit_is_bounded(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);

        for ($i = 0; $i < 5; $i++) {
            $this->api($token, 'GET', '/field/session', self::OTHER_DEVICE)->assertStatus(401);
        }
        $this->assertSame(1, AuditLog::where('action', 'auth.device_mismatch')->count());
        $this->travel(6)->minutes();
        $this->api($token, 'GET', '/field/session', self::OTHER_DEVICE)->assertStatus(401);
        $this->assertSame(2, AuditLog::where('action', 'auth.device_mismatch')->count());
    }

    public function test_f5_revoke_audit_lists_the_affected_users(): void
    {
        $a = $this->driver(Role::DRIVER, 'a.driver@example.test');
        $b = $this->driver(Role::HELPER, 'b.helper@example.test');
        $this->fieldToken($a);
        $this->fieldToken($b);
        [, $sv] = $this->webToken();

        $this->api($sv, 'POST', '/admin/field-devices/'.$this->deviceRow($a)->id.'/revoke', null)->assertOk();

        $after = AuditLog::where('action', 'field.device_revoked')->firstOrFail()->after;
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $after['userIds']);
        $this->assertSame(2, $after['rowsMarked']);
    }

    public function test_f6_device_rows_per_user_are_capped_and_a_repeat_login_does_not_duplicate(): void
    {
        $user = $this->driver();
        for ($i = 0; $i < FieldDeviceService::MAX_DEVICES_PER_USER + 3; $i++) {
            $this->travel(1)->minutes();
            $this->fieldToken($user, self::uuid());
        }
        $this->assertSame(FieldDeviceService::MAX_DEVICES_PER_USER, FieldDevice::where('user_id', $user->id)->count());
        $this->assertSame(FieldDeviceService::MAX_DEVICES_PER_USER, $user->tokens()->count());
        $this->fieldToken($user, self::DEVICE);
        $this->fieldToken($user, self::DEVICE);
        $this->assertSame(FieldDeviceService::MAX_DEVICES_PER_USER, FieldDevice::where('user_id', $user->id)->count());
    }

    public function test_f6_pruning_never_lifts_a_revoke(): void
    {
        $user = $this->driver();
        $this->fieldToken($user);
        [, $sv] = $this->webToken();
        $this->api($sv, 'POST', '/admin/field-devices/'.$this->deviceRow($user)->id.'/revoke', null)->assertOk();
        for ($i = 0; $i < FieldDeviceService::MAX_DEVICES_PER_USER + 2; $i++) {
            $this->fieldToken($user, self::uuid());
        }

        $this->assertNotNull($this->deviceRow($user)->revoked_at);
        $this->fieldLogin($user->email)->assertStatus(403)->assertJsonPath('error.code', 'DEVICE_REVOKED');
    }

    public function test_f7_the_ip_limit_is_per_ip_and_username(): void
    {
        $this->app->forgetInstance('Illuminate\\Routing\\Middleware\\ThrottleRequests');
        $this->app->forgetInstance('App\\Http\\Middleware\\ThrottlePerRoute'); // T086-03: the `throttle` alias
        $this->withMiddleware();
        $a = $this->driver(Role::DRIVER, 'a.driver@example.test');
        $b = $this->driver(Role::DRIVER, 'b.driver@example.test');

        for ($i = 0; $i < 10; $i++) {
            $this->fieldLogin($a->email, self::PASSWORD, self::uuid());
        }
        $this->fieldLogin($a->email, self::PASSWORD, self::uuid())->assertStatus(429);
        $this->fieldLogin($b->email)->assertOk(); // a colleague behind the same NAT is not in the same bucket
    }

    public function test_f8_auth_me_with_a_field_token_needs_the_device_but_web_tokens_do_not(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        [, $web] = $this->webToken();

        $this->api($token, 'GET', '/auth/me', self::OTHER_DEVICE)->assertStatus(401);
        $this->api($token, 'GET', '/auth/me', null)->assertStatus(401);
        $this->api($token, 'GET', '/auth/me', self::DEVICE)->assertOk();
        $this->api($web, 'GET', '/auth/me', null)->assertOk();
    }

    public function test_f9_and_rec4_wrong_credentials_carry_the_issue_code_and_the_email_is_case_insensitive(): void
    {
        $user = $this->driver(Role::DRIVER, 'Budi.Driver@Example.test');

        $this->fieldLogin($user->email, 'wrong-password-1')->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED')->assertJsonPath('error.details.0.issue', 'INVALID_CREDENTIALS');
        $this->fieldLogin('BUDI.DRIVER@EXAMPLE.TEST')->assertOk();
    }
}
