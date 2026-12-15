<?php

namespace Tests\Feature\Rbac;

use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SOD-15 (SECURITY-PLAN §5.3): separation of duties is evaluated per user and per record, never per role
 * combination. Skeleton from T-049: the permission union and the checks that exist today are real tests; the
 * placeholders below are marked with the task that adds the rule and must be filled in there.
 */
class MultiRoleSodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    /** @param  string[]  $roles */
    private function userWith(array $roles): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::whereIn('code', $roles)->pluck('id'));

        return $user->fresh();
    }

    public function test_dist_admin_plus_supervisor_holds_the_union_of_both_roles(): void
    {
        $user = $this->userWith([Role::DIST_ADMIN, Role::SUPERVISOR]);

        $this->assertTrue($user->hasPermission('request:enter'));
        $this->assertTrue($user->hasPermission('request:validate'));
        $this->assertFalse($user->hasPermission('plan:approve'));
        $this->assertFalse($user->hasPermission('admin:users'));
    }

    public function test_dist_admin_plus_supervisor_cannot_validate_a_request_they_entered(): void
    {
        $user = $this->userWith([Role::DIST_ADMIN, Role::SUPERVISOR]);
        $own = DistributionRequest::factory()->create(['status' => 'in_review', 'requester_user_id' => $user->id]);
        $others = DistributionRequest::factory()->create(['status' => 'in_review']);

        $this->assertFalse($user->can('validate', $own), 'SOD-01: not the entering user, whatever the role mix');
        $this->assertTrue($user->can('validate', $others));
    }

    public function test_supervisor_plus_manager_approves_only_plans_they_neither_built_nor_submitted(): void
    {
        $user = $this->userWith([Role::SUPERVISOR, Role::MANAGER]);
        $other = User::factory()->create()->id;

        $built = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $user->id, 'submitted_by' => $other]);
        $submitted = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $other, 'submitted_by' => $user->id]);
        $theirs = DistributionPlan::factory()->create(['status' => 'pending_approval', 'created_by' => $other, 'submitted_by' => $other]);

        $this->assertFalse($user->can('approve', $built), 'SOD-03: built it');
        $this->assertFalse($user->can('approve', $submitted), 'SOD-03: submitted it');
        $this->assertTrue($user->can('approve', $theirs), 'per record, not per role combination');
    }

    // PLACEHOLDERS: each row of the SECURITY-PLAN §5.3 table gets a multi-role case in the task that implements it.

    /** SOD-01 and SOD-02 (T-056): through the API, per record, with the specific refusal codes. */
    public function test_dist_admin_plus_supervisor_is_refused_on_requests_they_entered_completed_or_submitted(): void
    {
        $user = $this->userWith([Role::DIST_ADMIN, Role::SUPERVISOR]);
        $other = User::factory()->create()->id;
        $body = ['decision' => 'validate', 'priority' => 'high'];
        $cases = [
            'entered' => ['entered_by' => $user->id, 'completed_by' => null, 'submitted_by' => $other, 'SOD_OWN_ENTRY'],
            'completed' => ['entered_by' => $other, 'completed_by' => $user->id, 'submitted_by' => $other, 'SOD_OWN_COMPLETION'],
            'submitted' => ['entered_by' => $other, 'completed_by' => $other, 'submitted_by' => $user->id, 'SOD_OWN_COMPLETION'],
        ];
        foreach ($cases as $label => $case) {
            $code = array_pop($case);
            $request = DistributionRequest::factory()->create($case + ['status' => 'in_review', 'requester_user_id' => null]);
            $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/validate", $body)
                ->assertForbidden()->assertJsonPath('error.code', $code);
            $this->assertSame('in_review', $request->fresh()->status->value, $label);
        }

        $untouched = DistributionRequest::factory()->create(['status' => 'in_review', 'requester_user_id' => null, 'entered_by' => $other, 'submitted_by' => $other]);
        $this->actingAs($user)->postJson("/api/v1/requests/{$untouched->id}/validate", $body)->assertOk()
            ->assertJsonPath('data.status', 'validated');
        // SOD-02: the operational priority is part of validation, so it is refused on the same records.
        $own = DistributionRequest::factory()->create(['status' => 'in_review', 'entered_by' => $user->id]);
        $this->actingAs($user)->postJson("/api/v1/requests/{$own->id}/validate", ['decision' => 'validate', 'priority' => 'low'])->assertForbidden();
        $this->assertNotSame('low', $own->fresh()->priority->value);
    }

    public function test_placeholder_sod_rows_for_dist_admin_plus_supervisor(): void
    {
        $this->markTestIncomplete('T-063 (SOD-03 plan editor), T-067 (SOD-05 loading check), T-064 (SOD-09 downtime), T-067 (SOD-18 critical flag) add the multi-role cases here.');
    }

    public function test_placeholder_sod_rows_for_supervisor_plus_manager(): void
    {
        $this->markTestIncomplete('T-063 (SOD-03/04: approve and plan change by a Supervisor+Manager), T-067 (SOD-05, SOD-18) add the multi-role cases here.');
    }
}
