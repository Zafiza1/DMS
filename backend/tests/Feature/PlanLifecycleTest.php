<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Services\PlanLifecycle;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** T-027: plan lifecycle — validate, submit, approve, reject, cancel (FR-011/012/017/018; APR-0005 D-02/D-04). */
class PlanLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /**
     * A draft built through the API. Defaults give a clean plan; overrides create violations.
     *
     * @return array{plan: array<string, mixed>, request: DistributionRequest, vehicle: Vehicle}
     */
    private function draft(float $weightKg = 500, ?Vehicle $vehicle = null, array $tripOverrides = []): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', $weightKg)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle ??= Vehicle::factory()->create(['capacity_weight_kg' => 2000]);

        $plan = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [array_merge([
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ], $tripOverrides)],
        ])->assertCreated()->json('data');

        return ['plan' => $plan, 'request' => $request, 'vehicle' => $vehicle];
    }

    /** The version the approving manager looked at. */
    private function reviewed(string $planId): array
    {
        return ['expected_updated_at' => DistributionPlan::findOrFail($planId)->updated_at->toIso8601String()];
    }

    private function submitted(): array
    {
        $draft = $this->draft();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']['id']}/submit")->assertOk();

        return $draft;
    }

    public function test_validate_returns_the_engine_summary_for_builders_only(): void
    {
        $id = $this->draft(3000)['plan']['id'];

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/validate")
            ->assertOk()
            ->assertJsonPath('data.errors', 1)
            ->assertJsonPath('data.violations.0.code', 'CAPACITY_EXCEEDED');

        foreach (['superadmin@dms.local', 'distadmin@dms.local', 'driver@dms.local'] as $email) {
            $this->actingAs($this->user($email))->postJson("/api/v1/plans/{$id}/validate")->assertForbidden();
        }
    }

    public function test_capacity_is_blocked_on_volume_area_and_a_missing_vehicle_value(): void
    {
        $over = $this->draft(500);
        $over['request']->update(['cargo_volume_m3' => 13, 'cargo_area_m2' => 21]);
        $response = $this->actingAs($this->planner)->postJson("/api/v1/plans/{$over['plan']['id']}/validate")
            ->assertOk()->assertJsonPath('data.violations.0.code', 'CAPACITY_EXCEEDED');
        $this->assertSame(['volume', 'area'], array_column($response->json('data.violations.0.context.details'), 'dimension'));

        $missing = $this->draft(500, Vehicle::factory()->create(['capacity_deck_area_m2' => null]));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$missing['plan']['id']}/validate")
            ->assertOk()->assertJsonPath('data.violations.0.code', 'VEHICLE_CAPACITY_MISSING')->assertJsonPath('data.violations.0.context.dimensions', ['area']);
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$missing['plan']['id']}/submit")
            ->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'VEHICLE_CAPACITY_MISSING');
    }

    public function test_submit_is_blocked_by_errors_and_needs_acknowledged_warnings(): void
    {
        $blocked = $this->draft(3000)['plan']['id'];
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$blocked}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'CAPACITY_EXCEEDED');
        $this->assertSame('draft', DistributionPlan::find($blocked)->status->value);

        $late = $this->draft(500, null, ['planned_arrival_at' => '2026-12-10 18:00:00']);
        DistributionRequest::whereKey($late['request']->id)->update(['needed_by' => '2026-12-10 09:00:00']);
        $id = $late['plan']['id'];

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.warnings', 1);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['acknowledge_warnings' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_approval');

        $plan = DistributionPlan::find($id);
        $this->assertSame($this->planner->id, $plan->submitted_by);
        $this->assertNotNull($plan->submitted_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.submitted', 'entity_id' => $id]);
    }

    public function test_submit_of_a_version_the_planner_did_not_see_is_refused(): void
    {
        $id = $this->draft()['plan']['id'];
        $seen = DistributionPlan::findOrFail($id)->updated_at->toIso8601String();
        DistributionPlan::whereKey($id)->update(['updated_at' => now()->addMinute()]); // someone saved meanwhile

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['expected_updated_at' => $seen])->assertConflict()->assertJsonPath('error.code', 'CONFLICT');
        $this->assertSame('draft', DistributionPlan::find($id)->status->value);

        $current = DistributionPlan::findOrFail($id)->updated_at->toIso8601String();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['expected_updated_at' => $current])->assertOk();
    }

    public function test_only_a_manager_other_than_builder_and_submitter_approves(): void
    {
        $id = $this->submitted()['plan']['id'];

        foreach ([$this->planner, $this->user('superadmin@dms.local'), $this->user('distadmin@dms.local'), $this->user('driver@dms.local')] as $user) {
            $this->actingAs($user)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertForbidden();
        }
        $this->assertSame('pending_approval', DistributionPlan::find($id)->status->value);

        // A manager who submitted the plan may not approve it.
        $own = $this->draft()['plan']['id'];
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$own}/submit")->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$own}/approve", $this->reviewed($own))->assertForbidden();
    }

    public function test_approval_activates_plan_trips_requests_and_stores_version_1(): void
    {
        $draft = $this->submitted();
        $id = $draft['plan']['id'];

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", ['note' => 'OK, berangkat pagi'] + $this->reviewed($id))
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.trips.0.status', 'assigned');

        $plan = DistributionPlan::find($id);
        $this->assertSame($this->manager->id, $plan->approved_by);
        $this->assertSame('planned', $draft['request']->fresh()->status->value);

        $version = PlanVersion::where('plan_id', $id)->firstOrFail();
        $this->assertSame(1, $version->version);
        $this->assertSame($plan->code, $version->snapshot['plan']['code']);
        $this->assertSame($this->manager->id, $version->snapshot['plan']['approved_by']);
        $this->assertSame($draft['vehicle']->plate_no, $version->snapshot['trips'][0]['vehicle']);
        $this->assertSame([], $version->snapshot['violations_at_approval']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.approved', 'entity_id' => $id]);

        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$id}", [
            'expected_updated_at' => $plan->updated_at->toIso8601String(), 'shipments' => [], 'trips' => [],
        ])->assertForbidden();
    }

    public function test_approval_rechecks_constraints_at_that_moment(): void
    {
        $draft = $this->submitted();
        $draft['vehicle']->update(['status' => 'maintenance']); // truck broke down after submission
        VehicleBlock::factory()->create(['vehicle_id' => $draft['vehicle']->id, 'starts_at' => now()->subYear()]);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$draft['plan']['id']}/approve", $this->reviewed($draft['plan']['id']))
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'VEHICLE_BLOCKED');

        $this->assertSame('pending_approval', DistributionPlan::find($draft['plan']['id'])->status->value);
        $this->assertSame('validated', $draft['request']->fresh()->status->value);
    }

    public function test_approval_rechecks_the_requests(): void
    {
        $draft = $this->submitted();
        $draft['request']->update(['status' => 'cancelled']);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$draft['plan']['id']}/approve", $this->reviewed($draft['plan']['id']))->assertConflict()->assertJsonPath('error.code', 'REQUESTS_CHANGED');
    }

    public function test_a_plan_that_is_no_longer_pending_answers_plan_state_invalid(): void
    {
        $id = $this->submitted()['plan']['id'];
        $stale = DistributionPlan::findOrFail($id);
        $review = $this->reviewed($id);
        DistributionPlan::whereKey($id)->update(['status' => 'active']);

        // The policy answers 403 for a plan that is no longer pending; a request that raced past it reaches the service.
        Route::post('/api/v1/_t/approve', fn () => app(PlanLifecycle::class)->approve($stale, $this->manager, null, $review['expected_updated_at']));

        $this->actingAs($this->manager)->postJson('/api/v1/_t/approve')->assertConflict()
            ->assertJsonPath('error.code', 'PLAN_STATE_INVALID')
            ->assertJsonPath('error.message', 'Status rencana tidak mengizinkan aksi ini (aktif)');
    }

    public function test_versions_list_approved_snapshots_for_plan_viewers_only(): void
    {
        $id = $this->submitted()['plan']['id'];
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk()
            ->assertJsonPath('data.createdById', $this->planner->id)
            ->assertJsonPath('data.submittedById', $this->planner->id)
            ->assertJsonPath('data.approvedById', $this->manager->id)
            ->assertJsonPath('data.approvedBy', $this->manager->name);

        $this->actingAs($this->user('superadmin@dms.local'))->getJson("/api/v1/plans/{$id}/versions")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.version', 1)
            ->assertJsonPath('data.0.createdBy', $this->manager->name)
            ->assertJsonPath('data.0.change', null)
            ->assertJsonPath('data.0.snapshot.plan.version', 1);

        $this->actingAs($this->user('driver@dms.local'))->getJson("/api/v1/plans/{$id}/versions")->assertForbidden();
    }

    public function test_versions_hide_other_plans_trip_codes_from_non_builders(): void
    {
        $first = $this->draft();
        $second = $this->draft(500, $first['vehicle']); // same vehicle, date and shift as a draft trip elsewhere
        $id = $second['plan']['id'];
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['acknowledge_warnings' => true])->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();

        $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}/versions")
            ->assertJsonPath('data.0.snapshot.violations_at_approval.0.context.other_trip', $first['plan']['trips'][0]['code']);

        foreach (['superadmin@dms.local', 'distadmin@dms.local'] as $email) {
            $this->actingAs($this->user($email))->getJson("/api/v1/plans/{$id}/versions")->assertOk()
                ->assertJsonPath('data.0.snapshot.violations_at_approval.0.code', 'VEHICLE_TENTATIVELY_BOOKED')
                ->assertJsonMissingPath('data.0.snapshot.violations_at_approval.0.context.other_trip');
        }
    }

    public function test_detail_shows_the_last_cancel_reason(): void
    {
        $id = $this->draft()['plan']['id'];
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Permintaan dibatalkan sales'])->assertOk()
            ->assertJsonPath('data.lastDecision.action', 'cancelled')
            ->assertJsonPath('data.lastDecision.note', 'Permintaan dibatalkan sales');
    }

    public function test_detail_shows_the_last_reject_reason(): void
    {
        $id = $this->submitted()['plan']['id'];
        $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}")->assertJsonMissingPath('data.lastDecision');

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Pisahkan rute utara'])->assertOk();

        $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}")
            ->assertJsonPath('data.lastDecision.action', 'rejected')
            ->assertJsonPath('data.lastDecision.note', 'Pisahkan rute utara')
            ->assertJsonPath('data.lastDecision.by', $this->manager->name);
    }

    public function test_reject_returns_the_plan_to_draft_with_a_reason(): void
    {
        $id = $this->submitted()['plan']['id'];

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/reject")->assertUnprocessable()->assertJsonValidationErrors(['note']);
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Gabungkan dengan rute utara'])
            ->assertOk()->assertJsonPath('data.status', 'draft');

        $this->assertNull(DistributionPlan::find($id)->submitted_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.rejected', 'entity_id' => $id]);
    }

    public function test_cancel_draft_by_planner_and_active_by_manager_only(): void
    {
        $draft = $this->draft();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$draft['plan']['id']}/cancel", ['note' => 'Tidak jadi'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame('cancelled', Trip::where('plan_id', $draft['plan']['id'])->value('status')->value);

        $active = $this->submitted();
        $id = $active['plan']['id'];
        $validator = $this->user('superadmin@dms.local');
        $active['request']->update(['validated_by' => $validator->id, 'validated_at' => '2026-12-04 08:00:00']);
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Batal'])->assertForbidden();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Customer menunda pesanan'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');

        $request = $active['request']->fresh();
        $this->assertSame('validated', $request->status->value, 'request returns to the planning queue');
        $this->assertSame($validator->id, $request->validated_by, 'original validation record kept');
        $this->assertSame('2026-12-04 08:00:00', $request->validated_at->toDateTimeString());
        $this->assertSame('cancelled', Trip::where('plan_id', $id)->value('status')->value);

        // The freed request can be planned again.
        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items()->value('id'), 'qty' => 100]]]],
            'trips' => [],
        ])->assertCreated();
    }

    public function test_cancel_needs_a_reason_and_closed_plans_conflict(): void
    {
        $id = $this->draft()['plan']['id'];

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/cancel")->assertUnprocessable();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Dobel input'])->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Lagi'])->assertForbidden();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertForbidden();
    }

    public function test_active_plan_with_started_trips_cannot_be_cancelled(): void
    {
        $id = $this->submitted()['plan']['id'];
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();
        Trip::where('plan_id', $id)->update(['status' => 'in_transit']);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Batal mendadak'])->assertConflict()->assertJsonPath('error.code', 'PLAN_TRIPS_UNDER_WAY');
    }

    public function test_approving_a_version_the_manager_did_not_review_is_refused(): void
    {
        $id = $this->submitted()['plan']['id'];
        $stale = $this->reviewed($id);
        DistributionPlan::whereKey($id)->update(['updated_at' => now()->addMinute()]);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $stale)->assertConflict()->assertJsonPath('error.code', 'CONFLICT');
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve")->assertUnprocessable()->assertJsonValidationErrors(['expected_updated_at']);
        $this->assertSame('pending_approval', DistributionPlan::find($id)->status->value);
    }

    public function test_a_manager_who_edited_the_plan_cannot_approve_it(): void
    {
        $draft = $this->draft();
        $id = $draft['plan']['id'];
        $request = $draft['request'];

        $this->actingAs($this->manager)->patchJson("/api/v1/plans/{$id}", [
            'expected_updated_at' => $draft['plan']['updatedAt'],
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $draft['vehicle']->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [],
            ]],
        ])->assertOk();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertForbidden()
            ->assertJsonPath('error.code', 'SOD_OWN_PLAN')
            ->assertJsonPath('error.message', 'Anda ikut menyusun, mengubah, atau mengajukan rencana ini. Persetujuan harus dari Manajer lain');

        $otherManager = User::factory()->create();
        $otherManager->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());
        $this->actingAs($otherManager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();
    }

    public function test_cancelling_an_active_plan_leaves_requests_of_other_plans_alone(): void
    {
        $first = $this->submitted();
        $id = $first['plan']['id'];
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk();

        // The plan also once carried a shipment for a request that is now planned in another live plan.
        $other = $this->draft();
        $foreign = $other['request'];
        Shipment::factory()->create(['plan_id' => $id, 'distribution_request_id' => $foreign->id, 'seq' => 9, 'status' => 'cancelled']);
        $foreign->update(['status' => 'planned']);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Customer menunda'])->assertOk();

        $this->assertSame('validated', $first['request']->fresh()->status->value);
        $this->assertSame('planned', $foreign->fresh()->status->value, 'belongs to another live plan');
    }

    public function test_viewers_do_not_see_other_plans_trip_codes_in_violations(): void
    {
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-SECRET']);
        $id = $this->draft(500, $vehicle)['plan']['id'];

        $planner = $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}")->assertOk()->getContent();
        $this->assertStringContainsString('TRIP-SECRET', $planner);

        $warehouse = User::factory()->create(); // a read-only plan viewer: Admin Distribusi
        $warehouse->roles()->attach(Role::where('code', Role::DIST_ADMIN)->firstOrFail());
        $body = $this->actingAs($warehouse)->getJson("/api/v1/plans/{$id}")->assertOk();
        $this->assertStringNotContainsString('TRIP-SECRET', $body->getContent());
        $this->assertContains('VEHICLE_DOUBLE_BOOKED', array_column($body->json('data.validation.violations'), 'code'));
    }

    public function test_rejecting_manager_cannot_approve_resubmission(): void
    {
        $plan = $this->submitted()['plan'];
        $id = $plan['id'];
        $second = User::factory()->create(['is_active' => true]);
        $second->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Muatan belum lengkap'])->assertOk()->assertJsonPath('data.status', 'draft');
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_PLAN');
        $this->assertSame('pending_approval', DistributionPlan::find($id)->status->value);
        $this->actingAs($second)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertOk()->assertJsonPath('data.status', 'active');
    }

    public function test_a_super_admin_activates_their_own_plan_without_a_manager(): void
    {
        $superAdmin = User::where('is_primary_super_admin', true)->firstOrFail();
        $this->planner = $superAdmin->fresh();
        $draft = $this->draft();
        $id = $draft['plan']['id'];

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['acknowledge_warnings' => true])
            ->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.trips.0.status', 'assigned');

        $plan = DistributionPlan::find($id);
        $this->assertSame([$superAdmin->id, $superAdmin->id], [$plan->submitted_by, $plan->approved_by]);
        $this->assertSame('planned', $draft['request']->fresh()->status->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.submitted', 'entity_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.approved', 'entity_id' => $id]);
    }

    public function test_a_super_admin_approves_an_own_plan_that_was_already_waiting(): void
    {
        $superAdmin = User::where('is_primary_super_admin', true)->firstOrFail();
        $id = $this->submitted()['plan']['id'];
        DistributionPlan::whereKey($id)->update(['created_by' => $superAdmin->id, 'submitted_by' => $superAdmin->id]);

        $this->actingAs($superAdmin->fresh())->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))
            ->assertOk()->assertJsonPath('data.status', 'active');
    }

    public function test_super_admin_without_the_permission_cannot_approve_plan(): void
    {
        $id = $this->submitted()['plan']['id'];
        $superAdmin = $this->user('superadmin@dms.local');

        $this->actingAs($superAdmin)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))->assertForbidden();
        $this->actingAs($superAdmin)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Tidak boleh'])->assertForbidden();
        $this->assertSame('pending_approval', DistributionPlan::find($id)->status->value);
    }

    public function test_trip_assign_counts_as_editor(): void
    {
        $draft = $this->draft();
        $id = $draft['plan']['id'];
        $trip = Trip::where('plan_id', $id)->firstOrFail();

        // The Manager assigns a vehicle to the trip of someone else's draft, then the plan is submitted by the Supervisor.
        $this->actingAs($this->manager)->postJson("/api/v1/trips/{$trip->id}/assign", $this->reviewed($id) + [
            'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 2000])->id,
        ])->assertOk();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", $this->reviewed($id))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_PLAN');
    }
}
