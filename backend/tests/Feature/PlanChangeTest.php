<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Changes\Events\PlanChangeRequested;
use App\Domain\Planning\Changes\PlanChangeService;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** T-028: controlled change to an active plan (FR-017; APR-0005 D-01/D-04). */
class PlanChangeTest extends TestCase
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

    private function secondManager(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());

        return $user;
    }

    /**
     * An approved plan (version 1): one request of 100 units, one trip on a 2000 kg truck.
     *
     * @return array{plan: DistributionPlan, trip: Trip, shipment: Shipment, request: DistributionRequest, vehicle: Vehicle}
     */
    private function activePlan(float $weightKg = 500): array
    {
        $request = DistributionRequest::factory()->withCargo(100, 'general', $weightKg)->create(['status' => 'validated'])->fresh(['items', 'locations']);
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);

        $id = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 100]]]],
            'trips' => [[
                'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/approve", [
            'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
        ])->assertOk()->assertJsonPath('data.status', 'active');

        $plan = DistributionPlan::findOrFail($id);

        return [
            'plan' => $plan,
            'trip' => Trip::where('plan_id', $id)->firstOrFail(),
            'shipment' => Shipment::where('plan_id', $id)->firstOrFail(),
            'request' => $request,
            'vehicle' => $vehicle,
        ];
    }

    /** @param  array<string, mixed>  $sections */
    private function change(DistributionPlan $plan, string $kind, array $sections, ?User $as = null, array $extra = []): TestResponse
    {
        return $this->actingAs($as ?? $this->planner)->postJson("/api/v1/plans/{$plan->id}/changes", [
            'kind' => $kind, 'reason' => 'Truk utama masuk bengkel', 'base_version' => $plan->fresh()->version,
        ] + $extra + $sections);
    }

    public function test_a_change_by_a_super_admin_is_applied_at_once(): void
    {
        $active = $this->activePlan();
        $superAdmin = User::where('is_primary_super_admin', true)->firstOrFail();
        $truck = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $tripId = $active['plan']->trips()->value('id');

        $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $tripId, 'vehicle_id' => $truck->id]]], $superAdmin->fresh(), ['acknowledge_warnings' => true])
            ->assertCreated()->assertJsonPath('data.status', 'approved');
        $this->assertSame(2, $active['plan']->fresh()->version);
        $this->assertDatabaseHas('trips', ['id' => $tripId, 'vehicle_id' => $truck->id]);
    }

    public function test_vehicle_change_is_pending_until_the_manager_approves_it_as_version_2(): void
    {
        Event::fake([PlanChangeRequested::class, PlanChangeDecided::class]);
        $active = $this->activePlan();
        $replacement = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);

        // Active plans are not edited directly (D-01).
        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$active['plan']->id}", [
            'expected_updated_at' => $active['plan']->updated_at->toIso8601String(), 'shipments' => [], 'trips' => [],
        ])->assertForbidden();

        $changeId = $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $active['trip']->id, 'vehicle_id' => $replacement->id]]])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.kind', 'vehicle')
            ->assertJsonPath('data.source', 'planner')
            ->assertJsonPath('data.baseVersion', 1)
            ->assertJsonPath('data.tripId', $active['trip']->id)
            ->assertJsonPath('data.validation.errors', 0)
            ->json('data.id');

        $this->assertSame($active['vehicle']->id, $active['trip']->fresh()->vehicle_id, 'plan unchanged while pending');
        $this->assertSame(1, $active['plan']->fresh()->version);
        Event::assertDispatched(PlanChangeRequested::class);

        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$changeId}/approve", ['note' => 'Setuju'])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.resultingPlanVersion', 2)
            ->assertJsonPath('data.plan.version', 2)
            ->assertJsonPath('data.decidedBy.id', $this->manager->id);

        $this->assertSame($replacement->id, $active['trip']->fresh()->vehicle_id);
        $this->assertSame('assigned', $active['trip']->fresh()->status->value);
        $this->assertSame(2, $active['plan']->fresh()->version);

        $v2 = PlanVersion::where('plan_id', $active['plan']->id)->where('version', 2)->firstOrFail();
        $this->assertSame($replacement->plate_no, $v2->snapshot['trips'][0]['vehicle']);
        $this->assertSame($changeId, $v2->snapshot['change']['id']);
        $this->assertSame(1, $v2->snapshot['change']['from_version']);
        $this->assertSame($active['vehicle']->plate_no, PlanVersion::where('plan_id', $active['plan']->id)->where('version', 1)->value('snapshot')['trips'][0]['vehicle']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'plan_change.requested', 'entity_id' => $changeId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan_change.approved', 'entity_id' => $changeId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.changed', 'entity_id' => $active['plan']->id]);
        Event::assertDispatched(PlanChangeDecided::class, fn ($e) => $e->change->id === $changeId);
    }

    public function test_only_a_manager_other_than_the_requester_decides(): void
    {
        $active = $this->activePlan();
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]]];

        $byPlanner = $this->change($active['plan'], 'vehicle', $body)->assertCreated()->json('data.id');
        foreach ([$this->planner, $this->user('superadmin@dms.local'), $this->user('distadmin@dms.local'), $this->user('driver@dms.local')] as $user) {
            $this->actingAs($user)->postJson("/api/v1/plan-changes/{$byPlanner}/approve")->assertForbidden();
            $this->actingAs($user)->postJson("/api/v1/plan-changes/{$byPlanner}/reject", ['note' => 'Tidak perlu'])->assertForbidden();
        }

        // A manager who requested a change cannot decide it; another manager can.
        $this->actingAs($this->planner)->postJson("/api/v1/plan-changes/{$byPlanner}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $byManager = $this->change($active['plan'], 'vehicle', $body, $this->manager)->assertCreated()->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$byManager}/approve")->assertForbidden();
        $this->actingAs($this->secondManager())->postJson("/api/v1/plan-changes/{$byManager}/approve")->assertOk();
    }

    /**
     * SOD-04 pair (Q-S7-6): a Supervisor plus Manager builds and submits the plan, a Supervisor requests a change.
     * Whether the builder may decide it depends on `strict_plan_change_sod` (default off).
     *
     * @return array{plan: DistributionPlan, builder: User, change: string}
     */
    private function changeOnPlanBuiltByDecider(): array
    {
        $builder = User::factory()->create(['is_active' => true]);
        $builder->roles()->attach(Role::whereIn('code', [Role::SUPERVISOR, Role::MANAGER])->pluck('id'));
        $requester = $this->planner;

        $this->planner = $builder->fresh();
        $active = $this->activePlan();
        $this->planner = $requester;

        $change = $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $active['trip']->id, 'vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 3000])->id]]])
            ->assertCreated()->json('data.id');

        return ['plan' => $active['plan'], 'builder' => $builder->fresh(), 'change' => $change];
    }

    public function test_plan_builder_can_decide_change_when_strict_sod_is_off(): void
    {
        $x = $this->changeOnPlanBuiltByDecider();

        $this->assertDatabaseMissing('app_settings', ['key' => 'strict_plan_change_sod']);
        $this->actingAs($x['builder'])->postJson("/api/v1/plan-changes/{$x['change']}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
    }

    public function test_plan_builder_cannot_decide_change_when_strict_sod_is_on(): void
    {
        $x = $this->changeOnPlanBuiltByDecider();
        DB::table('app_settings')->updateOrInsert(['key' => 'strict_plan_change_sod'], ['value' => json_encode(true), 'updated_at' => now()]);

        $this->actingAs($x['builder'])->postJson("/api/v1/plan-changes/{$x['change']}/approve")->assertForbidden();
        $this->actingAs($x['builder'])->postJson("/api/v1/plan-changes/{$x['change']}/reject", ['note' => 'Tidak perlu'])->assertForbidden();
        $this->assertTrue($this->secondManager()->can('decide', PlanChangeRequest::findOrFail($x['change'])), 'a Manager who did not build or submit still decides');
        $this->actingAs($this->secondManager())->postJson("/api/v1/plan-changes/{$x['change']}/approve")->assertOk();

        // The service re-checks on the locked row even when the policy is bypassed.
        $second = $this->changeOnPlanBuiltByDecider();
        $this->actingAs($second['builder']);
        try {
            app(PlanChangeService::class)->approve(PlanChangeRequest::findOrFail($second['change']), $second['builder'], null);
            $this->fail('strict SoD must refuse the plan builder');
        } catch (ApiProblem $e) {
            $this->assertSame('SOD_OWN_PLAN', $e->errorCode);
        }
    }

    public function test_change_requests_only_on_active_plans_by_builders(): void
    {
        $active = $this->activePlan();
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]];

        foreach (['superadmin@dms.local', 'distadmin@dms.local', 'driver@dms.local'] as $email) {
            $this->change($active['plan'], 'schedule', $body, $this->user($email))->assertForbidden();
        }

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$active['plan']->id}/cancel", ['note' => 'Batal kirim'])->assertOk();
        $this->change($active['plan'], 'schedule', $body)->assertForbidden();
    }

    public function test_a_change_that_breaks_constraints_is_refused_with_violations(): void
    {
        $active = $this->activePlan(1500);
        $small = Vehicle::factory()->create(['capacity_weight_kg' => 1000]);

        $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $active['trip']->id, 'vehicle_id' => $small->id]]])
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'CAPACITY_EXCEEDED');

        $this->assertSame(0, PlanChangeRequest::count());
        $this->assertSame($active['vehicle']->id, $active['trip']->fresh()->vehicle_id, 'dry run rolled back');
    }

    public function test_approval_rechecks_constraints_and_keeps_the_change_pending_on_errors(): void
    {
        $active = $this->activePlan();
        $replacement = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);
        $id = $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $active['trip']->id, 'vehicle_id' => $replacement->id]]])->json('data.id');

        $replacement->update(['status' => 'maintenance']);
        VehicleBlock::factory()->create(['vehicle_id' => $replacement->id, 'starts_at' => now()->subYear()]);

        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'VEHICLE_BLOCKED');

        $this->assertSame('pending', PlanChangeRequest::find($id)->status->value);
        $this->assertSame($active['vehicle']->id, $active['trip']->fresh()->vehicle_id);
        $this->assertSame(1, $active['plan']->fresh()->version);

        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/reject")->assertUnprocessable()->assertJsonValidationErrors(['note']);
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/reject", ['note' => 'Truk pengganti juga rusak'])
            ->assertOk()->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.decisionNote', 'Truk pengganti juga rusak');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertForbidden();
    }

    public function test_a_change_is_pinned_to_the_plan_version_it_was_made_against(): void
    {
        $active = $this->activePlan();
        $first = $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])->json('data.id');
        $second = $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'malam']]])->json('data.id');

        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$first}/approve")->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$second}/approve")->assertConflict()->assertJsonPath('error.code', 'PLAN_CHANGE_STALE');
        $this->assertSame('siang', $active['trip']->fresh()->shift);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$active['plan']->id}/changes", [
            'kind' => 'schedule', 'reason' => 'Ganti shift', 'base_version' => 1,
            'trips' => [['trip_id' => $active['trip']->id, 'shift' => 'malam']],
        ])->assertConflict()->assertJsonPath('error.code', 'CONFLICT');
    }

    public function test_kind_limits_the_fields_and_references_must_belong_to_the_plan(): void
    {
        $active = $this->activePlan();
        $other = $this->activePlan();

        $this->change($active['plan'], 'vehicle', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips.0.shift']);
        $this->change($active['plan'], 'qty', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips']);
        $this->change($active['plan'], 'schedule', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['proposed_change']);
        $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $other['trip']->id, 'shift' => 'siang']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips.0.trip_id']);
        $this->change($active['plan'], 'qty', ['shipments' => [['shipment_id' => $active['shipment']->id,
            'planned_qty' => [['request_item_id' => $other['request']->items->first()->id, 'qty' => 100]]]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['shipments.0.planned_qty.0.request_item_id']);
        $this->change($active['plan'], 'split', ['new_shipments' => [['key' => 'n1', 'distribution_request_id' => $other['request']->id,
            'planned_qty' => [['request_item_id' => $other['request']->items->first()->id, 'qty' => 1]]]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['new_shipments.0.distribution_request_id']);

        $this->assertSame(0, PlanChangeRequest::count());
    }

    public function test_quantity_change_must_keep_the_request_total(): void
    {
        $active = $this->activePlan();

        $this->change($active['plan'], 'qty', ['shipments' => [['shipment_id' => $active['shipment']->id,
            'planned_qty' => [['request_item_id' => $active['request']->items->first()->id, 'qty' => 90]]]]])
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'QTY_MISMATCH');
    }

    public function test_split_onto_a_new_trip_after_approval(): void
    {
        $active = $this->activePlan();
        $itemId = $active['request']->items->first()->id;
        $second = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);

        $id = $this->change($active['plan'], 'split', [
            'shipments' => [['shipment_id' => $active['shipment']->id, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 60]]]],
            'new_shipments' => [['key' => 'n1', 'distribution_request_id' => $active['request']->id, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 40]]]],
            'new_trips' => [[
                'vehicle_id' => $second->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 08:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'stops' => [['role' => 'depot', 'label' => 'Gudang']], 'shipments' => ['n1'],
            ]],
        ])->assertCreated()->json('data.id');

        $this->assertSame(1, Shipment::where('plan_id', $active['plan']->id)->count(), 'nothing written before approval');

        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertOk();

        $shipments = Shipment::where('plan_id', $active['plan']->id)->orderBy('seq')->get();
        $this->assertCount(2, $shipments);
        $this->assertSame(60.0, (float) $shipments[0]->planned_qty[0]['qty']);
        $this->assertSame(40.0, (float) $shipments[1]->planned_qty[0]['qty']);
        $newTrip = Trip::where('plan_id', $active['plan']->id)->whereKeyNot($active['trip']->id)->firstOrFail();
        $this->assertSame('assigned', $newTrip->status->value);
        $this->assertSame($shipments[1]->id, $newTrip->jobs()->value('shipment_id'));
        $this->assertSame($active['trip']->id, $shipments[0]->tripJobs()->value('trip_id'), 'existing job kept');
        $this->assertSame('planned', $active['request']->fresh()->status->value);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$active['plan']->id}/validate")->assertForbidden(); // active: read via GET
        $this->actingAs($this->planner)->getJson("/api/v1/plans/{$active['plan']->id}")
            ->assertJsonPath('data.version', 2)->assertJsonPath('data.validation.errors', 0);
    }

    public function test_trips_under_way_cannot_be_changed(): void
    {
        $active = $this->activePlan();
        $active['trip']->update(['status' => 'in_transit']);

        $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips.0.trip_id']);
    }

    public function test_warnings_need_acknowledgement(): void
    {
        $active = $this->activePlan();
        DistributionRequest::whereKey($active['request']->id)->update(['needed_by' => '2026-12-10 09:00:00']);
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'planned_arrival_at' => '2026-12-10 18:00:00']]];

        $this->change($active['plan'], 'schedule', $body)->assertUnprocessable()->assertJsonPath('validation.errors', 0);
        $this->change($active['plan'], 'schedule', $body, null, ['acknowledge_warnings' => true])
            ->assertCreated()->assertJsonPath('data.validation.warnings', 1);
    }

    public function test_requester_withdraws_and_plan_cancellation_closes_pending_changes(): void
    {
        $active = $this->activePlan();
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]];

        $mine = $this->change($active['plan'], 'schedule', $body)->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$mine}/cancel")->assertForbidden();
        $this->actingAs($this->planner)->postJson("/api/v1/plan-changes/{$mine}/cancel", ['note' => 'Salah input'])->assertOk();
        $this->actingAs($this->planner)->postJson("/api/v1/plan-changes/{$mine}/cancel")->assertForbidden();

        $open = $this->change($active['plan'], 'schedule', $body)->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$active['plan']->id}/cancel", ['note' => 'Order dibatalkan'])->assertOk();
        $this->assertSame('cancelled', PlanChangeRequest::find($open)->status->value);
        $this->assertStringContainsString('Order dibatalkan', PlanChangeRequest::find($open)->decision_note);
    }

    public function test_viewers_list_and_read_changes(): void
    {
        $active = $this->activePlan();
        $id = $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])->json('data.id');

        foreach (['superadmin@dms.local', 'supervisor@dms.local', 'distadmin@dms.local'] as $email) {
            $this->actingAs($this->user($email))->getJson("/api/v1/plans/{$active['plan']->id}/changes")->assertOk()->assertJsonPath('data.0.id', $id);
            $this->actingAs($this->user($email))->getJson("/api/v1/plan-changes/{$id}")->assertOk()->assertJsonPath('data.reason', 'Truk utama masuk bengkel');
        }
        $this->actingAs($this->user('driver@dms.local'))->getJson("/api/v1/plans/{$active['plan']->id}/changes")->assertForbidden();
        $this->actingAs($this->user('driver@dms.local'))->getJson("/api/v1/plan-changes/{$id}")->assertForbidden();
    }

    public function test_shipments_that_have_moved_on_cannot_be_put_on_or_taken_off_trips(): void
    {
        $active = $this->activePlan();
        $active['shipment']->update(['status' => 'delivered']);
        $spare = Trip::factory()->create(['plan_id' => $active['plan']->id, 'status' => 'planned', 'trip_date' => '2026-12-10']);

        $this->change($active['plan'], 'split', ['trips' => [['trip_id' => $spare->id, 'shipments' => [$active['shipment']->id]]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips.0.shipments.0']);
        $this->change($active['plan'], 'split', ['trips' => [['trip_id' => $active['trip']->id, 'cancel' => true]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['trips.0.shipments']);
        $this->assertSame(0, PlanChangeRequest::count());
    }

    public function test_plan_cancellation_audits_and_announces_each_closed_change(): void
    {
        $active = $this->activePlan();
        $id = $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])->json('data.id');
        Event::fake([PlanChangeDecided::class]);

        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$active['plan']->id}/cancel", ['note' => 'Order dibatalkan'])->assertOk();

        $this->assertDatabaseHas('audit_logs', ['action' => 'plan_change.cancelled', 'entity_id' => $id]);
        Event::assertDispatched(PlanChangeDecided::class, fn ($e) => $e->change->id === $id);
    }

    public function test_pending_changes_per_plan_are_capped(): void
    {
        $active = $this->activePlan();
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]];
        for ($i = 0; $i < PlanChangeService::MAX_PENDING_PER_PLAN; $i++) {
            PlanChangeRequest::create(['plan_id' => $active['plan']->id, 'kind' => 'schedule', 'source' => 'planner', 'reason' => 'Isi antrean',
                'proposed_change' => ['base_version' => 1] + $body, 'requested_by' => $this->planner->id, 'requested_at' => now(), 'status' => 'pending']);
        }

        $this->change($active['plan'], 'schedule', $body)->assertConflict()
            ->assertJsonPath('error.code', 'PLAN_CHANGE_LIMIT_REACHED')
            ->assertJsonPath('error.message', 'Rencana ini sudah punya '.PlanChangeService::MAX_PENDING_PER_PLAN.' permintaan perubahan yang menunggu. Putuskan atau tarik sebagian dulu');
    }

    public function test_a_manager_demoted_meanwhile_cannot_finish_a_decision(): void
    {
        $active = $this->activePlan();
        $id = $this->change($active['plan'], 'schedule', ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]])->json('data.id');
        $change = PlanChangeRequest::findOrFail($id);
        $this->manager->roles()->detach();

        try {
            app(PlanChangeService::class)->approve($change, $this->manager, null);
            $this->fail('a demoted manager must not decide');
        } catch (ApiProblem $e) {
            $this->assertSame([403, 'FORBIDDEN'], [$e->status, $e->errorCode]);
        }
    }

    public function test_service_guards_answer_with_their_own_codes_even_when_the_policy_is_bypassed(): void
    {
        $active = $this->activePlan();
        $body = ['trips' => [['trip_id' => $active['trip']->id, 'shift' => 'siang']]];
        $mine = PlanChangeRequest::findOrFail($this->change($active['plan'], 'schedule', $body, $this->manager)->json('data.id'));
        $theirs = PlanChangeRequest::findOrFail($this->change($active['plan'], 'schedule', $body)->json('data.id'));
        $service = app(PlanChangeService::class);

        // Probe routes call the service directly, as a second request racing the first would.
        Route::post('/api/v1/_t/own', fn () => $service->approve($mine, $this->manager, null));
        Route::post('/api/v1/_t/requester', fn () => $service->cancel($theirs, $this->manager, null));
        Route::post('/api/v1/_t/decided', function () use ($service, $theirs) {
            PlanChangeRequest::whereKey($theirs->id)->update(['status' => 'cancelled']);

            return $service->cancel($theirs, $this->planner, null);
        });

        $this->actingAs($this->manager);
        $this->postJson('/api/v1/_t/own')->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_CHANGE_REQUEST')
            ->assertJsonPath('error.message', 'Anda tidak dapat memutuskan permintaan perubahan yang Anda ajukan sendiri. Minta Manajer lain');
        $this->postJson('/api/v1/_t/requester')->assertForbidden()->assertJsonPath('error.code', 'PLAN_CHANGE_ONLY_REQUESTER')
            ->assertJsonPath('error.message', 'Hanya pengaju yang dapat menarik permintaan perubahan ini');
        $this->postJson('/api/v1/_t/decided')->assertConflict()->assertJsonPath('error.code', 'PLAN_CHANGE_ALREADY_DECIDED')
            ->assertJsonPath('error.message', 'Permintaan perubahan ini sudah diputuskan (dibatalkan)');
    }
}
