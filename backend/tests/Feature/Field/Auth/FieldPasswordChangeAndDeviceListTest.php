<?php

namespace Tests\Feature\Field\Auth;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Hash;

/** APR-0015: field-side password change and the Supervisor device list. */
class FieldPasswordChangeAndDeviceListTest extends FieldAuthTestCase
{
    public function test_forced_change_driver_completes_the_flow(): void
    {
        $user = $this->driver();
        $user->forceFill(['must_change_password' => true])->save();
        $token = $this->fieldLogin($user->email)->assertOk()->assertJsonPath('mustChangePassword', true)->json('token');
        $other = $this->fieldToken($user, self::OTHER_DEVICE);
        $this->api($token, 'GET', '/field/session')->assertStatus(403)->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');

        $this->api($token, 'POST', '/field/change-password', self::DEVICE, ['current_password' => self::PASSWORD, 'password' => self::GOOD_A])
            ->assertOk()->assertJsonPath('mustChangePassword', false);

        $this->api($token, 'GET', '/field/session')->assertOk();
        $this->api($other, 'GET', '/field/session', self::OTHER_DEVICE)->assertStatus(401);
        $this->assertTrue(Hash::check(self::GOOD_A, $user->fresh()->password));
        $this->assertFalse((bool) $user->fresh()->must_change_password);
        $this->assertSame(1, AuditLog::where('action', 'user.password_changed')->where('actor_user_id', $user->id)->count());
        $this->fieldLogin($user->email, self::GOOD_A)->assertOk();
    }

    public function test_policy_wrong_current_password_and_device_binding(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);

        $this->api($token, 'POST', '/field/change-password', self::DEVICE, ['current_password' => self::PASSWORD, 'password' => self::ELEVEN])->assertStatus(422);
        $this->api($token, 'POST', '/field/change-password', self::DEVICE, ['current_password' => self::PASSWORD, 'password' => self::PASSWORD])->assertStatus(422);
        $this->api($token, 'POST', '/field/change-password', self::DEVICE, ['current_password' => 'wrong-password-1', 'password' => self::GOOD_A])->assertStatus(422);
        $this->api($token, 'POST', '/field/change-password', self::OTHER_DEVICE, ['current_password' => self::PASSWORD, 'password' => self::GOOD_A])->assertStatus(401);
        [, $web] = $this->webToken();
        $this->api($web, 'POST', '/field/change-password', self::DEVICE, [])->assertStatus(403);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_wrong_password_message_is_the_login_text(): void
    {
        $user = $this->driver();

        $this->fieldLogin($user->email, 'wrong-password-1')->assertStatus(401)
            ->assertJsonPath('error.code', 'UNAUTHENTICATED')->assertJsonPath('error.message', 'E-mail atau kata sandi salah');
    }

    public function test_device_list_filters_paginates_and_hides_secrets(): void
    {
        $a = $this->driver(Role::DRIVER, 'a.driver@example.test');
        $b = $this->driver(Role::HELPER, 'b.helper@example.test');
        $this->fieldToken($a);
        $this->fieldToken($a, self::OTHER_DEVICE);
        $this->fieldToken($b, self::uuid());
        [, $svToken] = $this->webToken();
        $this->api($svToken, 'POST', '/admin/field-devices/'.FieldDevice::where('user_id', $b->id)->firstOrFail()->id.'/revoke', null)->assertOk();

        $all = $this->api($svToken, 'GET', '/admin/field-devices', null)->assertOk();
        $this->assertCount(3, $all->json('data'));
        $this->assertStringNotContainsString('token', strtolower(json_encode($all->json('data'))));
        $this->assertCount(2, $this->api($svToken, 'GET', '/admin/field-devices?user='.$a->id, null)->json('data'));
        $this->assertCount(1, $this->api($svToken, 'GET', '/admin/field-devices?status=revoked', null)->json('data'));
        $this->assertCount(2, $this->api($svToken, 'GET', '/admin/field-devices?status=active', null)->json('data'));

        $p1 = $this->api($svToken, 'GET', '/admin/field-devices?limit=2', null)->assertOk();
        $this->assertCount(2, $p1->json('data'));
        $p2 = $this->api($svToken, 'GET', '/admin/field-devices?limit=2&cursor='.$p1->json('meta.nextCursor'), null)->assertOk();
        $this->assertCount(1, $p2->json('data'));
        $this->assertNull($p2->json('meta.nextCursor'));

        $this->api($svToken, 'GET', '/admin/field-devices?status=x', null)->assertStatus(422);
        $this->api($svToken, 'GET', '/admin/field-devices?user=nope', null)->assertStatus(422);
        [, $mg] = $this->webToken(Role::MANAGER, 'mg@example.test');
        $this->api($mg, 'GET', '/admin/field-devices', null)->assertStatus(403);
        $this->assertSame(3, FieldDevice::count());
    }
}
