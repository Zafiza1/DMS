<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

/** T-053: role administration, four-eyes (APR-0011), SOD-06/07/08/17. */
class RoleAdminTest extends AdminTestCase
{
    /** These cases cover the four-eyes mode (DMS_ADMIN_FOUR_EYES=true, APR-0018). */
    protected bool $fourEyes = true;

    private function request(User $actor, User $target, array $body): TestResponse
    {
        return $this->as($actor)->postJson("/api/v1/admin/users/{$target->id}/roles", $body + ['reason' => 'Penugasan baru']);
    }

    private function confirm(User $by, string $id): TestResponse
    {
        return $this->as($by)->postJson("/api/v1/admin/role-changes/{$id}/confirm");
    }

    public function test_own_role_refused(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $this->request($sa, $sa, ['add' => ['supervisor']])->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ROLE')
            ->assertJsonStructure(['error' => ['code', 'message', 'details', 'correlationId']])->assertHeader('X-Correlation-Id');
        $this->assertSame(['super_admin'], $this->codes($sa));
    }

    public function test_own_password_via_admin_refused(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $this->as($sa)->patchJson("/api/v1/admin/users/{$sa->id}", ['password' => 'a-very-long-new-pass-1'])
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ROLE');
        $this->as($sa)->patchJson("/api/v1/admin/users/{$sa->id}", ['is_active' => false])->assertForbidden();
        $this->as($sa)->patchJson("/api/v1/admin/users/{$sa->id}", ['email' => 'new-me@example.test'])->assertForbidden();
        $this->as($sa)->patchJson("/api/v1/admin/users/{$sa->id}", ['name' => 'Nama Baru'])->assertOk();
    }

    public function test_non_privileged_change_applies_at_once_and_revokes_tokens(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::DRIVER);
        $target->createToken('t', ['web'], now()->addHour());

        $this->request($sa, $target, ['add' => ['supervisor'], 'remove' => ['driver']])->assertOk()->assertJsonPath('status', 'applied');
        $this->assertSame(['supervisor'], $this->codes($target));
        $this->assertSame(0, $target->tokens()->count());
        $pivot = DB::table('user_role')->where('user_id', $target->id)->first();
        $this->assertSame($sa->id, $pivot->granted_by);
        $this->assertNotNull($pivot->granted_at);
        $this->assertNotNull($pivot->role_change_request_id);
        $this->assertTrue(AuditLog::where('action', 'role.applied')->exists());
    }

    public function test_privileged_grant_pending_until_second_confirms(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $target->createToken('t', ['web'], now()->addHour());

        $id = $this->request($sa, $target, ['add' => ['manager']])->assertStatus(202)->assertJsonPath('status', 'pending_confirmation')->json('changeId');
        $this->assertSame(['supervisor'], $this->codes($target), 'not applied yet');
        $this->assertSame(1, $target->tokens()->count());

        $this->confirm($other, $id)->assertOk()->assertJsonPath('data.status', 'applied');
        $this->assertSame(['manager', 'supervisor'], $this->codes($target));
        $this->assertSame(0, $target->tokens()->count());
        $row = RoleChangeRequest::findOrFail($id);
        $this->assertSame($other->id, $row->decided_by);
        $this->assertNull($row->payload);
    }

    public function test_client_supplied_requires_confirmation_is_ignored(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['super_admin'], 'requires_confirmation' => false, 'status' => 'applied'])->assertStatus(202)->json('changeId');
        $row = RoleChangeRequest::findOrFail($id);
        $this->assertTrue($row->requires_confirmation);
        $this->assertSame('pending', $row->status);
        $this->assertSame(['supervisor'], $this->codes($target));
    }

    public function test_same_user_cannot_confirm(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $this->confirm($sa, $id)->assertForbidden()->assertJsonPath('error.code', 'CONFIRMATION_SAME_USER');
        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id}/reject")->assertForbidden()->assertJsonPath('error.code', 'CONFIRMATION_SAME_USER');
    }

    public function test_target_cannot_confirm(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPER_ADMIN);
        $id = $this->request($sa, $target, ['add' => ['manager']])->assertStatus(202)->json('changeId');
        $this->confirm($target, $id)->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ROLE');
    }

    public function test_manager_can_confirm(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['super_admin']])->assertStatus(202)->json('changeId');

        $this->confirm($manager, $id)->assertOk()->assertJsonPath('data.status', 'applied');
        $this->assertContains('super_admin', $this->codes($target));
        $this->assertSame($manager->id, RoleChangeRequest::findOrFail($id)->decided_by);
    }

    public function test_manager_can_reject_and_cannot_request_or_create(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $this->as($manager)->postJson("/api/v1/admin/role-changes/{$id}/reject")->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->assertSame(['supervisor'], $this->codes($target));

        $this->request($manager, $target, ['add' => ['manager']])->assertForbidden();
        $this->as($manager)->postJson('/api/v1/admin/users', ['name' => 'X', 'username' => 'x', 'role' => 'dist_admin', 'email' => 'x@example.test', 'password' => 'a-very-long-pass-123'])->assertForbidden();
        $this->as($manager)->patchJson("/api/v1/admin/users/{$target->id}", ['name' => 'Y'])->assertForbidden();
        $this->as($manager)->getJson('/api/v1/admin/users')->assertOk();
        $this->as($manager)->getJson('/api/v1/admin/roles')->assertOk();
        $this->as($manager)->getJson('/api/v1/admin/role-changes')->assertOk();
    }

    public function test_manager_cannot_confirm_own_change(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $id = $this->request($sa, $manager, ['add' => ['super_admin']])->assertStatus(202)->json('changeId');
        $this->confirm($manager, $id)->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ROLE');
    }

    public function test_other_roles_cannot_confirm_or_read(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        foreach ([Role::SUPERVISOR, Role::DIST_ADMIN, Role::DRIVER, Role::HELPER] as $code) {
            $u = $this->userWith($code);
            $this->confirm($u, $id)->assertForbidden();
            $this->as($u)->getJson('/api/v1/admin/users')->assertForbidden();
            $this->as($u)->getJson('/api/v1/admin/roles')->assertForbidden();
            $this->as($u)->getJson('/api/v1/admin/role-changes')->assertForbidden();
            $this->as($u)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['helper'], 'reason' => 'alasan ok'])->assertForbidden();
        }
        $this->assertSame('pending', RoleChangeRequest::findOrFail($id)->status);
    }

    public function test_stale_change_rejected(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);

        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $target->roles()->attach(Role::where('code', 'manager')->first()->id); // state moved
        $this->confirm($other, $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');

        $target2 = $this->userWith(Role::SUPERVISOR);
        $id2 = $this->request($sa, $target2, ['add' => ['manager']])->json('changeId');
        $this->travel(25)->hours();
        $this->confirm($other, $id2)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertSame('expired', RoleChangeRequest::findOrFail($id2)->status);
        $this->assertSame(['supervisor'], $this->codes($target2));
    }

    public function test_requester_who_lost_authority_makes_confirmation_stale(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $sa->forceFill(['is_active' => false])->save();
        $this->confirm($other, $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
    }

    public function test_confirm_twice_applies_once(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $a = $this->userWith(Role::SUPER_ADMIN);
        $b = $this->userWith(Role::MANAGER);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $this->confirm($a, $id)->assertOk();
        $this->confirm($b, $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertSame(1, DB::table('user_role')->where('user_id', $target->id)->where('role_change_request_id', $id)->count());
        // Scoped to this change: on PostgreSQL the dms_app pass keeps one schema for the run, and audit rows are append-only.
        $this->assertSame(1, AuditLog::where('action', 'role.applied')->where('entity_id', $id)->count());
    }

    public function test_requester_can_cancel_others_cannot(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$id}/cancel")->assertForbidden();
        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id}/cancel")->assertStatus(409);
    }

    public function test_one_pending_change_per_target(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $this->request($sa, $target, ['add' => ['manager']])->assertStatus(202);
        $this->request($sa, $target, ['add' => ['super_admin']])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT')
            ->assertJsonPath('error.details.0.issue', 'ROLE_CHANGE_PENDING');
    }

    public function test_credential_change_of_manager_needs_confirmation(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $oldHash = $manager->password;
        $manager->createToken('t', ['web'], now()->addHour());

        $res = $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['password' => 'a-very-long-new-pass-1'])->assertStatus(202);
        $this->assertSame('pending_confirmation', $res->json('status'));
        $this->assertSame($oldHash, $manager->fresh()->password, 'not applied yet');
        $this->assertStringNotContainsString('a-very-long-new-pass-1', json_encode($res->json()));
        $this->assertStringNotContainsString('password_hash', json_encode($res->json()));
        $this->assertSame(1, $manager->tokens()->count());

        $this->confirm($other, $res->json('changeId'))->assertOk();
        $fresh = $manager->fresh();
        $this->assertNotSame($oldHash, $fresh->password);
        $this->assertTrue(Hash::check('a-very-long-new-pass-1', $fresh->password));
        $this->assertSame(0, $manager->tokens()->count());
        $audit = AuditLog::where('action', 'user.credentials_changed')->firstOrFail();
        $this->assertSame(['password'], $audit->after['fields']);
        $this->assertStringNotContainsString('a-very-long-new-pass-1', json_encode($audit->toArray()));
    }

    public function test_deactivating_a_manager_is_pending_and_ordinary_user_is_immediate(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->closeSetupMode();
        $res = $this->as($sas[0])->patchJson("/api/v1/admin/users/{$mgs[0]->id}", ['is_active' => false])->assertStatus(409)
            ->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE'); // would leave one Manager
        $this->assertTrue($mgs[0]->fresh()->is_active);

        $third = $this->userWith(Role::MANAGER);
        $res = $this->as($sas[0])->patchJson("/api/v1/admin/users/{$third->id}", ['is_active' => false])->assertStatus(202);
        $this->assertTrue($third->fresh()->is_active);
        $this->confirm($sas[1], $res->json('changeId'))->assertOk();
        $this->assertFalse($third->fresh()->is_active);

        $plain = $this->userWith(Role::SUPERVISOR);
        $plain->createToken('t', ['web'], now()->addHour());
        $this->as($sas[0])->patchJson("/api/v1/admin/users/{$plain->id}", ['is_active' => false])->assertOk();
        $this->assertFalse($plain->fresh()->is_active);
        $this->assertSame(0, $plain->tokens()->count());
    }

    public function test_cannot_remove_second_to_last_manager(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->closeSetupMode();
        $this->request($sas[0], $mgs[0], ['remove' => ['manager']])->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
        $this->assertSame(['manager'], $this->codes($mgs[0]));
        $this->assertSame(0, RoleChangeRequest::count());
    }

    public function test_cannot_deactivate_second_to_last_super_admin(): void
    {
        ['sa' => $sas] = $this->withTwoOfEach();
        $this->closeSetupMode();
        $this->as($sas[1])->patchJson("/api/v1/admin/users/{$sas[0]->id}", ['is_active' => false])
            ->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
        $this->assertTrue($sas[0]->fresh()->is_active);
    }

    public function test_setup_mode_gives_a_warning_not_a_409(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $mg = $this->userWith(Role::MANAGER);
        $res = $this->request($sa, $mg, ['remove' => ['manager']])->assertStatus(202);
        $this->assertSame('LAST_PRIVILEGED_ROLE', $res->json('warnings.0.code'));
        $this->assertTrue(AuditLog::where('action', 'role.setup_warning')->exists());
    }

    public function test_notifications_sent(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $mg = $this->userWith(Role::MANAGER);
        $inactive = $this->userWith(Role::SUPER_ADMIN);
        $inactive->forceFill(['is_active' => false])->save();
        $bystander = $this->userWith(Role::SUPERVISOR);
        $target = $this->userWith(Role::SUPERVISOR);

        $id = $this->request($sa, $target, ['add' => ['manager']])->json('changeId');
        foreach ([$sa, $other, $mg] as $u) {
            $this->assertSame(['role.change_requested'], $u->notifications()->get()->pluck('data.event')->all());
        }
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(0, $bystander->notifications()->count());

        $this->confirm($other, $id)->assertOk();
        foreach ([$sa, $other, $mg] as $u) {
            $this->assertSame(['role.applied', 'role.change_requested'], $u->notifications()->get()->pluck('data.event')->sort()->values()->all());
        }

        $this->as($sa)->postJson('/api/v1/admin/users', ['name' => 'Baru', 'username' => 'baru', 'role' => 'dist_admin', 'email' => 'baru@example.test', 'password' => 'a-very-long-pass-123'])->assertCreated();
        $this->assertSame(3, $mg->notifications()->count());
    }

    public function test_audit_events_for_request_confirm_reject_cancel(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $id = $this->request($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->confirm($other, $id)->assertOk();
        $id2 = $this->request($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$id2}/reject")->assertOk();
        $id3 = $this->request($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id3}/cancel")->assertOk();
        $actions = AuditLog::pluck('action')->all();
        foreach (['role.change_requested', 'role.confirmed', 'role.applied', 'role.rejected', 'role.cancelled'] as $a) {
            $this->assertContains($a, $actions);
        }
    }

    public function test_expiry_command_expires_old_pending_changes(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $id = $this->request($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->travel(25)->hours();
        $this->artisan('dms:expire-role-changes')->assertSuccessful();
        $this->assertSame('expired', RoleChangeRequest::findOrFail($id)->status);
        $this->assertTrue(AuditLog::where('action', 'role.expired')->exists());
    }

    public function test_validation_and_uuid_params(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $t = $this->userWith(Role::SUPERVISOR);
        $this->as($sa)->postJson("/api/v1/admin/users/{$t->id}/roles", ['add' => ['admin'], 'reason' => 'alasan ok'])->assertStatus(422);
        $this->as($sa)->postJson("/api/v1/admin/users/{$t->id}/roles", ['add' => ['helper']])->assertStatus(422)->assertJsonPath('error.code', 'NOTE_REQUIRED');
        $this->as($sa)->postJson("/api/v1/admin/users/{$t->id}/roles", ['add' => ['helper'], 'remove' => ['helper'], 'reason' => 'alasan ok'])->assertStatus(422);
        $this->as($sa)->postJson("/api/v1/admin/users/{$t->id}/roles", ['reason' => 'alasan ok'])->assertStatus(422);
        $this->as($sa)->getJson('/api/v1/admin/users/not-a-uuid')->assertNotFound();
        $this->as($sa)->postJson('/api/v1/admin/role-changes/xyz/confirm')->assertNotFound();
        $this->as($sa)->getJson('/api/v1/admin/users?role=nonsense')->assertStatus(422);
        $this->as($sa)->getJson('/api/v1/admin/users?role=supervisor&active=true')->assertOk();
    }

    public function test_user_and_role_lists_never_expose_secrets(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $body = json_encode($this->as($sa)->getJson('/api/v1/admin/users')->assertOk()->json());
        $this->assertStringNotContainsString('password', $body);
        $this->assertStringNotContainsString('remember_token', $body);
        $roles = $this->as($sa)->getJson('/api/v1/admin/roles')->assertOk()->json('data');
        $this->assertCount(13, $roles); // six active and seven retired
        $this->assertContains('admin:role-confirm', collect($roles)->firstWhere('code', 'manager')['permissions']);
    }
}
