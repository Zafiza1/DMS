<?php

namespace Tests\Feature\Rbac;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/**
 * SOD-15 (SECURITY-PLAN §5.3): separation of duties is evaluated per user and per record, never per role
 * combination. Skeleton from T-049: the permission union and the checks that exist today are real tests; the
 * placeholders below are marked with the task that adds the rule and must be filled in there.
 */
class MultiRoleSodTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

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

    public function test_supervisor_plus_manager_who_assigned_a_trip_cannot_approve_that_plan(): void
    {
        $user = $this->userWith([Role::SUPERVISOR, Role::MANAGER]);
        $builder = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $plan = $this->draftPlan($builder);
        $trip = Trip::where('plan_id', $plan['id'])->firstOrFail();

        $this->actingAs($user)->postJson("/api/v1/trips/{$trip->id}/assign", $this->reviewedToken($plan['id']) + ['shift' => 'siang'])->assertOk();
        $this->actingAs($builder)->postJson("/api/v1/plans/{$plan['id']}/submit")->assertOk();

        $this->actingAs($user)->postJson("/api/v1/plans/{$plan['id']}/approve", $this->reviewedToken($plan['id']))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_PLAN');
        $this->assertSame('pending_approval', DistributionPlan::findOrFail($plan['id'])->status->value);
    }

    public function test_supervisor_plus_manager_cannot_decide_a_plan_change_they_requested(): void
    {
        $user = $this->userWith([Role::SUPERVISOR, Role::MANAGER]);
        $planId = $this->activePlanId();
        $trip = Trip::where('plan_id', $planId)->firstOrFail();

        $change = $this->actingAs($user)->postJson("/api/v1/plans/{$planId}/changes", [
            'kind' => 'vehicle', 'reason' => 'Truk masuk bengkel', 'base_version' => 1,
            'trips' => [['trip_id' => $trip->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]],
        ])->assertCreated()->json('data.id');

        $this->actingAs($user)->postJson("/api/v1/plan-changes/{$change}/approve")->assertForbidden();
        $this->actingAs($this->extraManager())->postJson("/api/v1/plan-changes/{$change}/approve")->assertOk();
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

    /** SOD-05 and SOD-18 (T-067): per user and per record, whatever the role mix. */
    public function test_dist_admin_plus_supervisor_cannot_record_the_loading_check_of_a_plan_they_built(): void
    {
        $user = $this->userWith([Role::DIST_ADMIN, Role::SUPERVISOR]);
        $s = $this->activeScenario();
        $s['plan']->forceFill(['created_by' => $user->id])->save();

        $this->actingAs($user)->putJson("/api/v1/plans/{$s['plan']->id}/loading-check", ['trip_id' => $s['trip']->id, 'result' => 'ok'])
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_LOADING_CHECK');

        $theirs = $this->activeScenario();
        $this->actingAs($user)->putJson("/api/v1/plans/{$theirs['plan']->id}/loading-check", ['trip_id' => $theirs['trip']->id, 'result' => 'ok'])->assertOk();
    }

    public function test_dist_admin_plus_supervisor_proposes_a_critical_flag_but_cannot_confirm_it(): void
    {
        $user = $this->userWith([Role::DIST_ADMIN, Role::SUPERVISOR]);
        $changeId = $this->actingAs($user)->putJson('/api/v1/readiness/checklist-template', ['items' => [['key' => 'p3k', 'critical' => true]]])
            ->assertStatus(202)->json('changeId');

        $this->actingAs($user)->postJson("/api/v1/readiness/checklist-template/changes/{$changeId}/confirm")->assertForbidden();
        $this->actingAs($this->extraManager())->postJson("/api/v1/readiness/checklist-template/changes/{$changeId}/confirm")->assertOk();
    }

    /**
     * SOD-09 (T-064 row, closed by T-090): downtime is a permission, not a per-record rule. A user who holds Supervisor next to
     * another role may create and clear downtime; the roles that lack Supervisor stay refused whatever they hold together.
     */
    public function test_downtime_follows_the_supervisor_role_for_multi_role_users(): void
    {
        foreach ([[Role::DIST_ADMIN, Role::SUPERVISOR], [Role::SUPERVISOR, Role::MANAGER]] as $roles) {
            $user = $this->userWith($roles);
            $vehicle = Vehicle::factory()->create();
            $this->actingAs($user)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'downtime', 'note' => 'Ban pecah'])->assertOk();
            $this->actingAs($user)->postJson("/api/v1/vehicles/{$vehicle->id}/downtime/clear", ['note' => 'Ban sudah diganti'])->assertOk();
        }

        $noSupervisor = $this->userWith([Role::DIST_ADMIN, Role::MANAGER]);
        $vehicle = Vehicle::factory()->create();
        $this->actingAs($noSupervisor)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'downtime', 'note' => 'Ban pecah'])->assertForbidden();
        $vehicle->forceFill(['status' => 'downtime'])->save();
        $this->actingAs($noSupervisor)->postJson("/api/v1/vehicles/{$vehicle->id}/downtime/clear", ['note' => 'Ban sudah diganti'])->assertForbidden();
    }

    public function test_supervisor_plus_manager_who_approved_a_plan_cannot_record_its_loading_check(): void
    {
        $user = $this->userWith([Role::SUPERVISOR, Role::MANAGER]);
        $plan = $this->submittedPlan();
        $this->actingAs($user)->postJson("/api/v1/plans/{$plan['id']}/approve", $this->reviewedToken($plan['id']))->assertOk();
        $trip = Trip::where('plan_id', $plan['id'])->firstOrFail();
        RequestItem::query()->whereIn('distribution_request_id', DistributionPlan::findOrFail($plan['id'])->shipments()->pluck('distribution_request_id'))->update(['cargo_class' => 'pressurized_gas']);

        $this->actingAs($user)->putJson("/api/v1/plans/{$plan['id']}/loading-check", ['trip_id' => $trip->id, 'result' => 'ok'])
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_LOADING_CHECK');
        $this->actingAs($this->userWith([Role::SUPERVISOR]))->putJson("/api/v1/plans/{$plan['id']}/loading-check", ['trip_id' => $trip->id, 'result' => 'ok'])->assertOk();
    }

    public function test_supervisor_plus_manager_cannot_confirm_their_own_critical_flag_but_can_confirm_another_persons(): void
    {
        $user = $this->userWith([Role::SUPERVISOR, Role::MANAGER]);
        $own = $this->actingAs($user)->putJson('/api/v1/readiness/checklist-template', ['items' => [['key' => 'p3k', 'critical' => true]]])
            ->assertStatus(202)->json('changeId');

        $this->actingAs($user)->postJson("/api/v1/readiness/checklist-template/changes/{$own}/confirm")
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_CHANGE_REQUEST');
        $this->assertFalse((bool) ChecklistItem::where('item_key', 'p3k')->value('critical'));

        $other = $this->actingAs($this->userWith([Role::SUPERVISOR]))->putJson('/api/v1/readiness/checklist-template', ['items' => [['key' => 'oil_coolant', 'critical' => true]]])
            ->assertStatus(202)->json('changeId');
        $this->actingAs($user)->postJson("/api/v1/readiness/checklist-template/changes/{$other}/confirm")->assertOk();
        $this->assertTrue((bool) ChecklistItem::where('item_key', 'oil_coolant')->value('critical'), 'per record, not per role combination');
    }
}
