<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Independent QA probes for T-028. */
class PlanChangeQaTest extends TestCase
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

    private function seqs(): array
    {
        return \DB::table('code_sequences')->pluck('last_value', 'prefix')->all();
    }

    public function test_duplicate_crew_member_in_one_trip_is_a_validation_error_not_a_500(): void
    {
        $a = $this->activePlan();
        $m = CrewMember::factory()->create()->id;
        $r = $this->change($a['plan'], 'crew', ['trips' => [['trip_id' => $a['trip']->id,
            'crew' => [['crew_member_id' => $m, 'role' => 'driver'], ['crew_member_id' => $m, 'role' => 'helper']]]]]);
        $this->assertContains($r->status(), [422], 'got '.$r->status());
    }

    public function test_dry_run_leaves_no_rows_or_sequence_gaps(): void
    {
        $a = $this->activePlan();
        $itemId = $a['request']->items->first()->id;
        $before = [$this->seqs(), Shipment::count(), Trip::count()];
        // Split whose qty sums wrong -> constraint refusal after rows were created in the savepoint.
        $this->change($a['plan'], 'split', [
            'new_shipments' => [['key' => 'n1', 'distribution_request_id' => $a['request']->id, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 5]]]],
            'new_trips' => [['vehicle_id' => Vehicle::factory()->create()->id, 'trip_date' => '2026-12-10', 'crew' => [], 'stops' => [], 'shipments' => ['n1']]],
        ])->assertUnprocessable();
        $this->assertSame($before, [$this->seqs(), Shipment::count(), Trip::count()]);
        $this->assertSame(0, \DB::table('trip_jobs')->where('shipment_id', '!=', $a['shipment']->id)->count());
    }

    public function test_crew_change_derives_driver_and_blocks_missing_driver(): void
    {
        $a = $this->activePlan();
        $u = User::factory()->create();
        $d = CrewMember::factory()->create(['user_id' => $u->id]);
        $id = $this->change($a['plan'], 'crew', ['trips' => [['trip_id' => $a['trip']->id, 'crew' => [['crew_member_id' => $d->id, 'role' => 'driver']]]]])->assertCreated()->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertOk();
        $this->assertSame($u->id, $a['trip']->fresh()->driver_id);
        $this->assertSame(1, $a['trip']->crew()->count());

        $this->change($a['plan'], 'crew', ['trips' => [['trip_id' => $a['trip']->id, 'crew' => []]]])
            ->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'TRIP_NO_DRIVER');
        $this->change($a['plan'], 'crew', ['trips' => [['trip_id' => $a['trip']->id, 'crew' => [['crew_member_id' => $d->id, 'role' => 'helper']]]]])
            ->assertUnprocessable();
    }

    public function test_schedule_clearing_departure_is_blocked(): void
    {
        $a = $this->activePlan();
        $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'scheduled_depart_at' => null]]])
            ->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'TRIP_NO_SCHEDULE');
    }

    public function test_stops_replaced_and_reordered(): void
    {
        $a = $this->activePlan();
        $loc = $a['request']->locations->first();
        $id = $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'stops' => [
            ['role' => 'depot', 'label' => 'G'], ['role' => 'delivery', 'label' => 'X', 'request_location_id' => $loc->id], ['role' => 'return', 'label' => 'R'],
        ]]]])->assertCreated()->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertOk();
        $this->assertSame(['G', 'X', 'R'], $a['trip']->stops()->orderBy('seq')->pluck('label')->all());
    }

    public function test_cancel_trip_and_move_shipment_to_new_trip(): void
    {
        $a = $this->activePlan();
        $r = $this->change($a['plan'], 'split', [
            'trips' => [['trip_id' => $a['trip']->id, 'cancel' => true]],
            'new_trips' => [['vehicle_id' => Vehicle::factory()->create(['capacity_weight_kg' => 2000])->id, 'trip_date' => '2026-12-10', 'scheduled_depart_at' => '2026-12-10 08:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']], 'stops' => [], 'shipments' => [$a['shipment']->id]]],
        ]);
        $this->assertSame(201, $r->status(), $r->getContent());
        $this->actingAs($this->manager)->postJson('/api/v1/plan-changes/'.$r->json('data.id').'/approve')->assertOk();
        $this->assertSame('cancelled', $a['trip']->fresh()->status->value);
        $this->assertSame(2, \DB::table('trip_jobs')->where('shipment_id', $a['shipment']->id)->count());
    }

    public function test_cancel_only_trip_without_replacement_is_blocked(): void
    {
        $a = $this->activePlan();
        $this->change($a['plan'], 'split', ['trips' => [['trip_id' => $a['trip']->id, 'cancel' => true]]])
            ->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'SHIPMENT_NOT_ON_TRIP');
    }

    public function test_shipment_in_two_trips_is_422_not_500(): void
    {
        $a = $this->activePlan();
        $r = $this->change($a['plan'], 'split', ['new_trips' => [
            ['vehicle_id' => Vehicle::factory()->create()->id, 'trip_date' => '2026-12-11', 'scheduled_depart_at' => '2026-12-11 08:00:00', 'crew' => [], 'stops' => [], 'shipments' => [$a['shipment']->id]],
            ['vehicle_id' => Vehicle::factory()->create()->id, 'trip_date' => '2026-12-12', 'scheduled_depart_at' => '2026-12-12 08:00:00', 'crew' => [], 'stops' => [], 'shipments' => [$a['shipment']->id]],
        ]]);
        $this->assertSame(422, $r->status(), $r->getContent());
    }

    public function test_noop_change_does_not_bump_version(): void
    {
        $a = $this->activePlan();
        $r = $this->change($a['plan'], 'vehicle', ['trips' => [['trip_id' => $a['trip']->id, 'vehicle_id' => $a['vehicle']->id]]]);
        $this->assertSame(422, $r->status(), 'a no-op change is accepted and would bump the plan version: '.$r->status());
    }

    public function test_plan_cancel_audits_and_notifies_closed_changes(): void
    {
        Event::fake([PlanChangeDecided::class]);
        $a = $this->activePlan();
        $id = $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'shift' => 'siang']]])->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$a['plan']->id}/cancel", ['note' => 'Order batal'])->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan_change.cancelled', 'entity_id' => $id]);
        Event::assertDispatched(PlanChangeDecided::class);
    }

    public function test_input_hardening(): void
    {
        $a = $this->activePlan();
        $t = ['trips' => [['trip_id' => $a['trip']->id, 'shift' => 'siang']]];
        $this->change($a['plan'], 'bogus', $t)->assertUnprocessable();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$a['plan']->id}/changes", ['kind' => 'schedule', 'reason' => 'abcdef', 'base_version' => 0] + $t)->assertUnprocessable();
        $r = $this->change($a['plan'], 'schedule', $t, null, ['status' => 'approved', 'requested_by' => 'x', 'source' => 'driver_exception', 'resulting_plan_version' => 9])->assertCreated();
        $this->assertSame('pending', $r->json('data.status'));
        $this->assertSame('planner', $r->json('data.source'));
        $this->assertNull($r->json('data.resultingPlanVersion'));
        $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'shift' => 'siang', 'status' => 'cancelled', 'plan_id' => 'x']]])->assertCreated();
        $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'shift' => 'siang', 'cancel' => false]]])->assertUnprocessable();
        $this->change($a['plan'], 'split', ['trips' => [['trip_id' => $a['trip']->id, 'cancel' => 'yes', 'shipments' => [$a['shipment']->id]]]])->assertUnprocessable();
    }

    public function test_reorder_jobs_keeps_ids_and_move_between_trips(): void
    {
        $a = $this->activePlan();
        $itemId = $a['request']->items->first()->id;
        // split the shipment into two on the same trip, then reorder
        $id = $this->change($a['plan'], 'split', [
            'shipments' => [['shipment_id' => $a['shipment']->id, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 60]]]],
            'new_shipments' => [['key' => 'n1', 'distribution_request_id' => $a['request']->id, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 40]]]],
            'trips' => [['trip_id' => $a['trip']->id, 'shipments' => ['n1', $a['shipment']->id]]],
        ])->assertCreated()->json('data.id');
        $oldJob = \DB::table('trip_jobs')->where('shipment_id', $a['shipment']->id)->value('id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertOk();
        $jobs = $a['trip']->jobs()->get();
        $this->assertSame(2, $jobs->count());
        $this->assertSame($a['shipment']->id, $jobs[1]->shipment_id);
        $this->assertSame($oldJob, $jobs[1]->id);
        $this->assertSame(1, $jobs[0]->seq);
    }

    public function test_moving_a_shipment_that_is_already_under_way_is_refused(): void
    {
        $a = $this->activePlan();
        $a['shipment']->update(['status' => 'in_transit']);
        $a['trip']->update(['status' => 'in_transit']);
        $r = $this->change($a['plan'], 'split', ['new_trips' => [
            ['vehicle_id' => Vehicle::factory()->create()->id, 'trip_date' => '2026-12-11', 'scheduled_depart_at' => '2026-12-11 08:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']], 'stops' => [], 'shipments' => [$a['shipment']->id]],
        ]]);
        $this->assertSame(422, $r->status(), 'in-transit shipment can be pulled onto a new trip: '.$r->status());
    }

    public function test_concurrent_pending_cannot_both_apply_and_approve_twice_conflicts(): void
    {
        $a = $this->activePlan();
        $id = $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'shift' => 'siang']]])->json('data.id');
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve")->assertOk();
        $r = $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$id}/approve");
        $this->assertContains($r->status(), [403, 409]);
        $this->assertSame(2, $a['plan']->fresh()->version);
        $this->assertSame(1, PlanVersion::where('plan_id', $a['plan']->id)->where('version', 2)->count());
    }

    public function test_unknown_trip_date_vs_depart_date_mismatch(): void
    {
        $a = $this->activePlan();
        $r = $this->change($a['plan'], 'schedule', ['trips' => [['trip_id' => $a['trip']->id, 'trip_date' => '2027-01-20']]]);
        $this->assertSame(422, $r->status(), 'trip_date moved 6 weeks away from scheduled_depart_at (2026-12-10) is accepted: '.$r->status());
    }
}
