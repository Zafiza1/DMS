<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-068: POST /plans/{id}/allocations, cylinder unit moves (FR-016a/c, SYSTEM-FLOW 7.3). */
class CylinderAllocationTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    private function cylinders(float $qty = 10, float $weightKg = 500, string $class = 'pressurized_gas'): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo($qty, $class, $weightKg)->create(['status' => 'validated'])->fresh(['items']);
    }

    /** @return array{0: string, 1: DistributionPlan} plan id and model: trip A carries all $qty, trip B is empty. */
    private function plan(DistributionRequest $request, float $qty = 10, int $capA = 6000, int $capB = 6000): array // $qty: planned on trip A
    {
        $trip = fn (int $cap, array $keys) => [
            'vehicle_id' => Vehicle::factory()->gasCertified()->create(['capacity_weight_kg' => $cap])->id,
            'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
            'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
            'shipment_keys' => $keys, 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
        ];

        $id = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => $qty]]]],
            'trips' => [$trip($capA, ['s1']), $trip($capB, [])],
        ])->assertCreated()->json('data.id');

        return [$id, DistributionPlan::findOrFail($id)];
    }

    /** Quantity of the request's first item per trip code. */
    private function carried(DistributionPlan $plan, DistributionRequest $request): array
    {
        $out = [];
        foreach (Trip::where('plan_id', $plan->id)->orderBy('code')->get() as $trip) {
            $out[$trip->code] = (float) $trip->jobs()->with('shipment')->get()
                ->sum(fn ($job) => $job->shipment->plannedQtyFor($request->items->first()->id));
        }

        return $out;
    }

    private function allocate(string $id, DistributionPlan $plan, array $body)
    {
        return $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/allocations",
            ['expected_updated_at' => $plan->fresh()->updated_at->toIso8601String()] + $body);
    }

    private function move(DistributionRequest $request, mixed $qty, string $from = 'TRIP-00001', string $to = 'TRIP-00002'): array
    {
        return ['moves' => [['request_item_id' => $request->items->first()->id, 'from_trip_key' => $from, 'to_trip_key' => $to, 'qty' => $qty]]];
    }

    public function test_moves_n_cylinders_between_trips(): void
    {
        $request = $this->cylinders();
        [$id, $plan] = $this->plan($request);
        $before = $plan->updated_at;

        $this->allocate($id, $plan, $this->move($request, 4))
            ->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.validation.errors', 0);

        $this->assertSame(['TRIP-00001' => 6.0, 'TRIP-00002' => 4.0], $this->carried($plan, $request));
        $this->assertTrue($plan->fresh()->updated_at->greaterThan($before), 'concurrency token moves on');
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.allocated', 'entity_id' => $id]);

        // A second move to the same trip joins the same shipment; moving everything back removes the emptied one.
        $this->allocate($id, $plan, $this->move($request, 2))->assertOk();
        $this->assertSame(['TRIP-00001' => 4.0, 'TRIP-00002' => 6.0], $this->carried($plan, $request));
        $this->assertSame(2, Shipment::where('plan_id', $id)->count());

        $this->allocate($id, $plan, $this->move($request, 6, 'TRIP-00002', 'TRIP-00001'))->assertOk();
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $request));
        $this->assertSame(1, Shipment::where('plan_id', $id)->count());
        // Trip B is empty again: the engine says so (a finding, not a refusal), and nothing else is wrong.
        $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}")->assertOk()->assertJsonPath('data.validation.errors', 1)
            ->assertJsonPath('data.validation.violations.0.code', 'TRIP_NO_JOBS');
    }

    public function test_move_larger_than_remaining_is_refused(): void
    {
        $request = $this->cylinders();
        [$id, $plan] = $this->plan($request);

        $this->allocate($id, $plan, $this->move($request, 11))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CYLINDER_MOVE_TOO_MANY')
            ->assertJsonPath('error.message', 'Sisa hanya 10 tabung');

        // From the unassigned rest: everything is on trip A, so nothing is left.
        $body = ['moves' => [['request_item_id' => $request->items->first()->id, 'to_trip_key' => 'TRIP-00002', 'qty' => 1]]];
        $this->allocate($id, $plan, $body)->assertStatus(422)->assertJsonPath('error.code', 'CYLINDER_MOVE_TOO_MANY')
            ->assertJsonPath('error.message', 'Sisa hanya 0 tabung');
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $request));
    }

    public function test_non_integer_counts_are_invalid(): void
    {
        $request = $this->cylinders();
        [$id, $plan] = $this->plan($request);

        foreach ([2.5, 0, -1, '3x', null, true] as $bad) {
            $this->allocate($id, $plan, $this->move($request, $bad))
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'CYLINDER_MOVE_INVALID');
        }
        $this->allocate($id, $plan, ['request_item_id' => $request->items->first()->id, 'trip_key' => 'TRIP-00002', 'target_qty' => 1.5])
            ->assertStatus(422)->assertJsonPath('error.code', 'CYLINDER_MOVE_INVALID');
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $request));

        $this->allocate($id, $plan, $this->move($request, 3.0))->assertOk(); // a whole number written as 3.0
        $this->assertSame(3.0, $this->carried($plan, $request)['TRIP-00002']);
    }

    public function test_double_drop_does_not_move_twice(): void
    {
        $request = $this->cylinders(); // 10 requested, 4 planned on trip A: 6 are still unassigned
        [$id, $plan] = $this->plan($request, 4);
        $body = ['request_item_id' => $request->items->first()->id, 'trip_key' => 'TRIP-00002', 'target_qty' => 3];

        $this->allocate($id, $plan, $body)->assertOk();
        $this->allocate($id, $plan, $body)->assertOk(); // the repeated drop of the same card
        $this->assertSame(['TRIP-00001' => 4.0, 'TRIP-00002' => 3.0], $this->carried($plan, $request));

        // The target can also go down again, returning cylinders to the unassigned rest, which a later target reuses.
        $this->allocate($id, $plan, ['target_qty' => 1] + $body)->assertOk();
        $this->assertSame(['TRIP-00001' => 4.0, 'TRIP-00002' => 1.0], $this->carried($plan, $request));
        $this->allocate($id, $plan, ['target_qty' => 6] + $body)->assertOk();
        $this->allocate($id, $plan, ['target_qty' => 6] + $body)->assertOk();
        $this->assertSame(['TRIP-00001' => 4.0, 'TRIP-00002' => 6.0], $this->carried($plan, $request));
        $this->allocate($id, $plan, ['target_qty' => 7] + $body)->assertStatus(422)->assertJsonPath('error.code', 'CYLINDER_MOVE_TOO_MANY')
            ->assertJsonPath('error.message', 'Sisa hanya 0 tabung');
    }

    public function test_capacity_exceeded_refuses_the_move(): void
    {
        // 10 cylinders weigh 5000 kg, 500 kg each: trip B takes 2000 kg, so 4 fit and 5 do not.
        $request = $this->cylinders(10, 5000);
        [$id, $plan] = $this->plan($request, 10, 6000, 2000);

        $response = $this->allocate($id, $plan, $this->move($request, 5))->assertStatus(422);
        $response->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');
        $issues = collect($response->json('error.details'))->pluck('issue');
        $this->assertTrue($issues->contains(fn ($c) => str_starts_with($c, 'CAPACITY')), 'engine capacity finding is reported: '.$issues->implode(','));
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $request), 'refused move is rolled back');

        $this->allocate($id, $plan, $this->move($request, 4))->assertOk();
        $this->assertSame(4.0, $this->carried($plan, $request)['TRIP-00002']);

        // The idempotent form is held to the same limit: 4 planned on A, 6 unassigned, trip B takes 4 at most.
        $second = $this->cylinders(10, 5000);
        [$id2, $plan2] = $this->plan($second, 4, 6000, 2000);
        [, $b] = Trip::where('plan_id', $id2)->orderBy('code')->pluck('code')->all();
        $body = ['request_item_id' => $second->items->first()->id, 'trip_key' => $b];
        $this->allocate($id2, $plan2, ['target_qty' => 5] + $body)->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');
        $this->allocate($id2, $plan2, ['target_qty' => 4] + $body)->assertOk();
    }

    public function test_incompatible_cargo_class_refuses_the_move(): void
    {
        $gas = $this->cylinders(10, 500);
        $other = DistributionRequest::factory()->withCargo(5, 'hazardous', 100)->create(['status' => 'validated'])->fresh(['items']);
        [$id, $plan] = $this->plan($gas);

        // Put the hazardous request on trip B through the normal document, then try to add gas next to it.
        $trips = $this->actingAs($this->planner)->getJson("/api/v1/plans/{$id}")->json('data.trips');
        $this->assertNotEmpty($trips);
        $tripB = Trip::where('plan_id', $id)->where('code', 'TRIP-00002')->firstOrFail();
        $shipment = Shipment::create([
            'code' => 'SHP-HAZ', 'plan_id' => $id, 'distribution_request_id' => $other->id, 'seq' => 1,
            'planned_qty' => [['request_item_id' => $other->items->first()->id, 'qty' => 5]], 'status' => 'pending',
        ]);
        $tripB->jobs()->create(['shipment_id' => $shipment->id, 'distribution_request_id' => $other->id, 'seq' => 1]);

        $response = $this->allocate($id, $plan, $this->move($gas, 2))->assertStatus(422);
        $response->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');
        $this->assertContains('CARGO_INCOMPATIBLE', collect($response->json('error.details'))->pluck('issue')->all());
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $gas));
    }

    public function test_serials_are_optional(): void
    {
        $request = $this->cylinders();
        [$id, $plan] = $this->plan($request);

        $this->allocate($id, $plan, $this->move($request, 1))->assertOk();

        $body = $this->move($request, 2);
        $body['moves'][0]['units'] = [['serial' => 'TB-0001'], ['serial' => null]];
        $this->allocate($id, $plan, $body)->assertOk();
        $this->assertSame(3.0, $this->carried($plan, $request)['TRIP-00002']);
    }

    public function test_repeated_target_changes_nothing_and_leaves_no_trace(): void
    {
        $request = $this->cylinders();
        [$id, $plan] = $this->plan($request, 4);
        $body = ['request_item_id' => $request->items->first()->id, 'trip_key' => 'TRIP-00002', 'target_qty' => 3];

        $this->allocate($id, $plan, $body)->assertOk();
        $token = $plan->fresh()->updated_at;
        $audits = AuditLog::where('entity_id', $id)->where('action', 'plan.allocated')->count();

        $this->allocate($id, $plan, $body)->assertOk();
        $this->assertTrue($plan->fresh()->updated_at->equalTo($token));
        $this->assertSame($audits, AuditLog::where('entity_id', $id)->where('action', 'plan.allocated')->count());
    }

    public function test_second_move_refused_rolls_back_the_first(): void
    {
        $request = $this->cylinders(10, 5000); // 500 kg each; trip B takes 2000 kg = 4 cylinders
        [$id, $plan] = $this->plan($request, 10, 6000, 2000);
        $item = $request->items->first()->id;
        $body = ['moves' => [
            ['request_item_id' => $item, 'from_trip_key' => 'TRIP-00001', 'to_trip_key' => 'TRIP-00002', 'qty' => 2],
            ['request_item_id' => $item, 'from_trip_key' => 'TRIP-00001', 'to_trip_key' => 'TRIP-00002', 'qty' => 3],
        ]];

        $this->allocate($id, $plan, $body)->assertStatus(422)->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');
        $this->assertSame(['TRIP-00001' => 10.0, 'TRIP-00002' => 0.0], $this->carried($plan, $request), 'the first move is undone too');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'plan.allocated', 'entity_id' => $id]);
    }

    public function test_other_items_and_states_are_refused(): void
    {
        $general = DistributionRequest::factory()->withCargo(10, 'general', 100)->create(['status' => 'validated'])->fresh(['items']);
        [$id, $plan] = $this->plan($general);

        [$ga, $gb] = Trip::where('plan_id', $id)->orderBy('code')->pluck('code')->all();
        $this->allocate($id, $plan, $this->move($general, 1, $ga, $gb))->assertStatus(422);

        $request = $this->cylinders();
        [$id2, $plan2] = $this->plan($request);
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id2}/allocations", ['expected_updated_at' => '2020-01-01T00:00:00Z'] + $this->move($request, 1))
            ->assertStatus(409);
        [$a, $b] = Trip::where('plan_id', $id2)->orderBy('code')->pluck('code')->all();
        $this->allocate($id2, $plan2, $this->move($request, 1, $a, 'TRIP-99999'))->assertStatus(422);
        $this->allocate($id2, $plan2, $this->move($request, 1, $a, $a))->assertStatus(422);

        $plan2->forceFill(['status' => 'pending_approval'])->save();
        $this->allocate($id2, $plan2, $this->move($request, 1, $a, $b))->assertForbidden();
    }
}
