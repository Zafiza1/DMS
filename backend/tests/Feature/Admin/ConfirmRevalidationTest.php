<?php

namespace Tests\Feature\Admin;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;

/**
 * QA-05, QA-06, QA-07 and QA-04 (error details): the confirm-time re-validation branches, on-demand expiry, the
 * reject and cancel notifications, and the 422 issue codes. Each test names the mutant of the QA review it kills.
 */
class ConfirmRevalidationTest extends AdminTestCase
{
    /** These cases cover the four-eyes mode (DMS_ADMIN_FOUR_EYES=true, APR-0018). */
    protected bool $fourEyes = true;

    private function patchUser(User $actor, User $target, array $body): TestResponse
    {
        return $this->as($actor)->patchJson("/api/v1/admin/users/{$target->id}", $body);
    }

    private function confirm(User $by, string $id): TestResponse
    {
        return $this->as($by)->postJson("/api/v1/admin/role-changes/{$id}/confirm");
    }

    private function roleRequest(User $actor, User $target, array $body): TestResponse
    {
        return $this->as($actor)->postJson("/api/v1/admin/users/{$target->id}/roles", $body + ['reason' => 'Penugasan baru']);
    }

    private function assertStillPending(string $id): void
    {
        $this->assertSame('pending', RoleChangeRequest::findOrFail($id)->status, 'a refused confirmation changes nothing');
    }

    // QA-05 -----------------------------------------------------------------------------------------------------

    public function test_deactivation_is_stale_when_the_target_was_deactivated_meanwhile(): void
    {
        ['sa' => $sas] = $this->withTwoOfEach();
        $manager = $this->userWith(Role::MANAGER);
        $id = $this->patchUser($sas[0], $manager, ['is_active' => false])->assertStatus(202)->json('changeId');
        $manager->forceFill(['is_active' => false])->save();

        $this->confirm($sas[1], $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertStillPending($id);
    }

    public function test_reactivation_is_stale_when_the_target_was_reactivated_meanwhile(): void
    {
        ['sa' => $sas] = $this->withTwoOfEach();
        $manager = $this->userWith(Role::MANAGER);
        $manager->forceFill(['is_active' => false])->save();
        $id = $this->patchUser($sas[0], $manager, ['is_active' => true])->assertStatus(202)->json('changeId');
        $manager->forceFill(['is_active' => true])->save();

        $this->confirm($sas[1], $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertStillPending($id);
    }

    public function test_deactivation_is_refused_at_confirm_when_it_would_breach_the_last_privileged_rule(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $third = $this->userWith(Role::MANAGER);
        // Three Managers: deactivating the third is fine when requested (setup mode is open, and no warning at all).
        $res = $this->patchUser($sas[0], $third, ['is_active' => false])->assertStatus(202);
        $this->assertSame([], $res->json('warnings'));
        // State moves: another Manager leaves; setup mode closes. Confirming would now leave one Manager.
        $mgs[1]->forceFill(['is_active' => false])->save();
        $this->closeSetupMode();

        $this->confirm($sas[1], $res->json('changeId'))->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
        $this->assertTrue($third->fresh()->is_active);
        $this->assertStillPending($res->json('changeId'));
    }

    public function test_role_removal_is_refused_at_confirm_when_it_would_breach_the_last_privileged_rule(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $third = $this->userWith(Role::MANAGER);
        $id = $this->roleRequest($sas[0], $third, ['remove' => ['manager']])->assertStatus(202)->json('changeId');
        $mgs[1]->forceFill(['is_active' => false])->save();
        $this->closeSetupMode();

        $this->confirm($sas[1], $id)->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
        $this->assertSame(['manager'], $this->codes($third));
        $this->assertStillPending($id);
    }

    public function test_credential_change_is_stale_when_the_new_email_was_taken_meanwhile(): void
    {
        ['sa' => $sas] = $this->withTwoOfEach();
        $manager = $this->userWith(Role::MANAGER);
        $oldEmail = $manager->email;
        $id = $this->patchUser($sas[0], $manager, ['email' => 'wanted@example.test'])->assertStatus(202)->json('changeId');
        User::factory()->create(['email' => 'Wanted@Example.test']);

        $this->confirm($sas[1], $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertSame($oldEmail, $manager->fresh()->email);
        $this->assertStillPending($id);
    }

    public function test_several_sensitive_changes_to_a_privileged_target_in_one_patch_are_refused(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);

        foreach ([['password' => 'a-very-long-new-pass-1', 'is_active' => false], ['email' => 'two@example.test', 'is_active' => false], ['password' => 'a-very-long-new-pass-1', 'email' => 'two@example.test', 'is_active' => false]] as $body) {
            $this->patchUser($sa, $manager, $body)->assertStatus(422)
                ->assertJsonPath('error.code', 'VALIDATION_FAILED')
                ->assertJsonPath('error.details.0.issue', 'ONE_SENSITIVE_CHANGE');
        }
        $this->assertSame(0, RoleChangeRequest::count());
        $this->assertTrue($manager->fresh()->is_active);
    }

    // QA-06 -----------------------------------------------------------------------------------------------------

    public function test_an_overdue_pending_change_does_not_block_a_new_request_before_the_job_runs(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $manager = $this->userWith(Role::MANAGER);
        $oldRoles = $this->roleRequest($sa, $target, ['add' => ['manager']])->assertStatus(202)->json('changeId');
        $oldCreds = $this->patchUser($sa, $manager, ['password' => 'a-very-long-new-pass-1'])->assertStatus(202)->json('changeId');
        $this->travel(25)->hours();

        $this->roleRequest($sa, $target, ['add' => ['super_admin']])->assertStatus(202);
        $this->patchUser($sa, $manager, ['password' => 'another-long-pass-22'])->assertStatus(202);
        $this->assertSame('expired', RoleChangeRequest::findOrFail($oldRoles)->status);
        $this->assertSame('expired', RoleChangeRequest::findOrFail($oldCreds)->status);
        $this->assertSame(1, DB::table('pending_credentials')->count(), 'the expired change lost its credentials');
    }

    public function test_cancelling_an_expired_change_marks_it_expired_and_drops_its_credentials(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $id = $this->patchUser($sa, $manager, ['password' => 'a-very-long-new-pass-1'])->assertStatus(202)->json('changeId');
        $this->travel(25)->hours();

        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id}/cancel")->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertSame('expired', RoleChangeRequest::findOrFail($id)->status);
        $this->assertSame(0, DB::table('pending_credentials')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.expired', 'entity_id' => $id]);
    }

    public function test_confirming_an_expired_change_drops_its_credentials(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $id = $this->patchUser($sa, $manager, ['password' => 'a-very-long-new-pass-1'])->assertStatus(202)->json('changeId');
        $this->travel(25)->hours();

        $this->confirm($other, $id)->assertStatus(409)->assertJsonPath('error.code', 'ROLE_CHANGE_STALE');
        $this->assertSame('expired', RoleChangeRequest::findOrFail($id)->status);
        $this->assertSame(0, DB::table('pending_credentials')->count());
        $this->assertTrue($manager->fresh()->must_change_password === false);
    }

    // QA-07 -----------------------------------------------------------------------------------------------------

    public function test_reject_and_cancel_notify_the_manager_and_all_super_admins(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $mg = $this->userWith(Role::MANAGER);
        $bystander = $this->userWith(Role::SUPERVISOR);

        $rejected = $this->roleRequest($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$rejected}/reject")->assertOk();
        $cancelled = $this->roleRequest($sa, $this->userWith(Role::SUPERVISOR), ['add' => ['manager']])->json('changeId');
        $this->as($sa)->postJson("/api/v1/admin/role-changes/{$cancelled}/cancel")->assertOk();

        foreach ([$sa, $other, $mg] as $u) {
            $events = $u->notifications()->get();
            $this->assertSame(['role.cancelled', 'role.change_requested', 'role.change_requested', 'role.rejected'], $events->pluck('data.event')->sort()->values()->all());
            $this->assertSame($rejected, $events->firstWhere('data.event', 'role.rejected')->data['changeId']);
            $this->assertSame($cancelled, $events->firstWhere('data.event', 'role.cancelled')->data['changeId']);
        }
        $this->assertSame(0, $bystander->notifications()->count());
    }

    // QA-04 -----------------------------------------------------------------------------------------------------

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_role_validation_problems_carry_stable_issue_codes(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);

        $this->roleRequest($sa, $target, ['add' => ['supervisor']])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'NO_CHANGE');
        $this->roleRequest($sa, $target, ['remove' => ['helper']])->assertStatus(422)->assertJsonPath('error.details.0.issue', 'NO_CHANGE');
        $this->roleRequest($sa, $target, ['add' => ['helper'], 'remove' => ['helper']])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'ROLE_IN_ADD_AND_REMOVE');

        DB::table('roles')->where('code', 'helper')->update(['retired_at' => now()]);
        $this->roleRequest($sa, $target, ['add' => ['helper']])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'ROLE_UNAVAILABLE');
        $this->assertSame(0, RoleChangeRequest::count());
    }
}
