<?php

namespace Tests\Feature\Field\Auth;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Identity\Models\Role;

/** T-073: Supervisor and Super Admin revoke a lost device; a revoked device gets no new token until re-enabled (ADR-0006 D12). */
class FieldDeviceRevokeTest extends FieldAuthTestCase
{
    public function test_supervisor_revokes_and_the_next_call_is_session_expired(): void
    {
        $user = $this->driver();
        $token = $this->fieldToken($user);
        $keep = $this->fieldToken($user, self::OTHER_DEVICE);
        [$sv, $svToken] = $this->webToken(Role::SUPERVISOR);

        $this->api($svToken, 'POST', '/admin/field-devices/'.$this->deviceRow($user)->id.'/revoke', null, ['reason' => 'HP hilang'])
            ->assertOk()->assertJsonPath('revoked', true)->assertJsonPath('tokensRevoked', 1);

        $this->api($token, 'GET', '/field/session')->assertStatus(401)->assertJsonPath('error.code', 'SESSION_EXPIRED');
        $this->api($keep, 'GET', '/field/session', self::OTHER_DEVICE)->assertOk();
        $row = $this->deviceRow($user);
        $this->assertNotNull($row->revoked_at);
        $this->assertSame($sv->id, $row->revoked_by);
        $this->assertSame('HP hilang', $row->revoke_reason);
        $audit = AuditLog::where('action', 'field.device_revoked')->firstOrFail();
        $this->assertSame($sv->id, $audit->actor_user_id);
        $this->assertSame(self::DEVICE, $audit->after['deviceId']);
    }

    public function test_revoked_device_cannot_get_a_token_until_reenabled(): void
    {
        $user = $this->driver();
        $this->fieldToken($user);
        [, $svToken] = $this->webToken(Role::SUPER_ADMIN, 'adi.sa@example.test');
        $id = $this->deviceRow($user)->id;
        $this->api($svToken, 'POST', "/admin/field-devices/{$id}/revoke", null)->assertOk();

        $this->fieldLogin($user->email)->assertStatus(403)->assertJsonPath('error.code', 'DEVICE_REVOKED');
        $this->fieldLogin($user->email, 'wrong-password-1')->assertStatus(401); // no device detail for a wrong password
        $this->assertSame(0, $user->tokens()->count());

        $this->api($svToken, 'POST', "/admin/field-devices/{$id}/reenable", null)->assertOk()->assertJsonPath('revoked', false);

        $this->fieldLogin($user->email)->assertOk();
        $this->assertNull($this->deviceRow($user)->revoked_at);
        $this->assertSame(1, AuditLog::where('action', 'field.device_reenabled')->count());
    }

    public function test_revoke_covers_every_user_of_the_shared_device(): void
    {
        $a = $this->driver(Role::DRIVER, 'a.driver@example.test');
        $b = $this->driver(Role::HELPER, 'b.helper@example.test');
        $tokenA = $this->fieldToken($a);
        $tokenB = $this->fieldToken($b);
        [, $svToken] = $this->webToken();

        $this->api($svToken, 'POST', '/admin/field-devices/'.$this->deviceRow($a)->id.'/revoke', null)->assertOk()->assertJsonPath('tokensRevoked', 2);

        $this->api($tokenA, 'GET', '/field/session')->assertStatus(401);
        $this->api($tokenB, 'GET', '/field/session')->assertStatus(401);
        $this->fieldLogin($b->email)->assertStatus(403)->assertJsonPath('error.code', 'DEVICE_REVOKED');
        $this->assertSame(2, FieldDevice::whereNotNull('revoked_at')->count());
    }

    public function test_revoke_is_idempotent_and_unknown_ids_are_404(): void
    {
        $user = $this->driver();
        $this->fieldToken($user);
        [, $svToken] = $this->webToken();
        $id = $this->deviceRow($user)->id;

        $this->api($svToken, 'POST', "/admin/field-devices/{$id}/revoke", null)->assertOk();
        $this->api($svToken, 'POST', "/admin/field-devices/{$id}/revoke", null)->assertOk()->assertJsonPath('tokensRevoked', 0);
        $this->api($svToken, 'POST', '/admin/field-devices/'.self::uuid().'/revoke', null)->assertStatus(404);
        $this->api($svToken, 'POST', "/admin/field-devices/{$id}/revoke", null, ['reason' => str_repeat('x', 121)])->assertStatus(422);
    }

    public function test_other_roles_and_field_tokens_cannot_revoke(): void
    {
        $user = $this->driver();
        $fieldToken = $this->fieldToken($user);
        $id = $this->deviceRow($user)->id;

        foreach ([Role::MANAGER, Role::DIST_ADMIN] as $i => $role) {
            [, $t] = $this->webToken($role, "other{$i}@example.test");
            $this->api($t, 'POST', "/admin/field-devices/{$id}/revoke", null)->assertStatus(403);
            $this->api($t, 'POST', "/admin/field-devices/{$id}/reenable", null)->assertStatus(403);
        }
        $this->api($fieldToken, 'POST', "/admin/field-devices/{$id}/revoke")->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
        $this->assertNull($this->deviceRow($user)->revoked_at);
        $this->api($fieldToken, 'GET', '/field/session')->assertOk();
    }
}
