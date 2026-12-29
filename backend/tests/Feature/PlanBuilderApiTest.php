<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Services\PlanBuilder;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** T-026: Plan Builder API — create/edit draft plans (FR-012, FR-015, FR-016; APR-0005 D-01/D-02). */
class PlanBuilderApiTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    private function request(float $qty = 100, string $class = 'general', float $weightKg = 1500, string $status = 'validated'): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo($qty, $class, $weightKg)->create(['status' => $status])->fresh(['items', 'locations']);
    }

    private function driverWithLogin(): CrewMember
    {
        $login = User::factory()->create();
        $login->roles()->attach(Role::where('code', Role::DRIVER)->firstOrFail());

        return CrewMember::factory()->create(['user_id' => $login->id]);
    }

    /** @param  string[]  $shipmentKeys */
    private function trip(Vehicle $vehicle, array $shipmentKeys, ?CrewMember $driver = null, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $vehicle->id,
            'trip_date' => '2026-12-10',
            'shift' => 'pagi',
            'scheduled_depart_at' => '2026-12-10 07:00:00',
            'crew' => [['crew_member_id' => ($driver ?? CrewMember::factory()->create())->id, 'role' => 'driver']],
            'shipment_keys' => $shipmentKeys,
            'stops' => [['role' => 'depot', 'label' => 'Gudang Utama']],
        ], $overrides);
    }

    private function line(DistributionRequest $request, float $qty): array
    {
        return ['request_item_id' => $request->items->first()->id, 'qty' => $qty];
    }

    public function test_planner_splits_one_request_60_40_across_two_trucks(): void
    {
        $request = $this->request(100, 'pressurized_gas', 1500);
        $driver = $this->driverWithLogin();

        $response = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'notes' => 'Customer A, 2 armada',
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 60)]],
                ['key' => 's2', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 40)]],
            ],
            'trips' => [
                $this->trip(Vehicle::factory()->gasCertified()->create(), ['s1'], $driver),
                $this->trip(Vehicle::factory()->gasCertified()->create(), ['s2']),
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.code', 'DP-000001')
            ->assertJsonPath('data.validation.errors', 0)
            ->assertJsonCount(2, 'data.shipments')
            ->assertJsonCount(2, 'data.trips')
            ->assertJsonPath('data.shipments.0.code', 'SHP-000001')
            ->assertJsonPath('data.trips.0.code', 'TRIP-00001');

        $plan = DistributionPlan::firstOrFail();
        $this->assertSame($this->planner->id, $plan->created_by);
        $this->assertSame([1, 2], Shipment::orderBy('seq')->pluck('seq')->all());
        $this->assertSame($driver->user_id, Trip::where('code', 'TRIP-00001')->value('driver_id'), 'driver login derived from crew');
        $this->assertNull(Trip::where('code', 'TRIP-00002')->value('driver_id'), 'external driver has no login');
        $this->assertSame('validated', $request->fresh()->status->value, 'requests become planned on approval (T-027)');
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.created', 'entity_id' => $plan->id]);
    }

    public function test_four_requests_consolidated_on_one_trip_keep_their_own_jobs(): void
    {
        $requests = collect(range(1, 4))->map(fn () => $this->request(10, 'general', 300));
        $shipments = $requests->map(fn ($r, $i) => ['key' => "s{$i}", 'distribution_request_id' => $r->id, 'planned_qty' => [$this->line($r, 10)]]);

        $response = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => $shipments->all(),
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s2', 's0', 's1', 's3'], null, [
                'stops' => [
                    ['role' => 'depot', 'label' => 'Gudang'],
                    ['role' => 'delivery', 'label' => 'Customer A', 'request_location_id' => $requests[0]->locations->firstWhere('role', 'delivery')->id],
                    ['role' => 'pickup', 'label' => 'Supplier C'],
                    ['role' => 'depot', 'label' => 'Gudang'],
                ],
            ])],
        ])->assertCreated()->assertJsonPath('data.validation.errors', 0);

        $jobs = TripJob::orderBy('seq')->get();
        $this->assertCount(4, $jobs);
        $this->assertSame($requests[2]->id, $jobs[0]->distribution_request_id, 'job order follows shipment_keys');
        foreach ($jobs as $job) {
            $this->assertSame($job->shipment->distribution_request_id, $job->distribution_request_id);
        }
        $this->assertSame(['depot', 'delivery', 'pickup', 'depot'], collect($response->json('data.trips.0.stops'))->pluck('role')->all());
    }

    public function test_draft_with_constraint_violations_is_saved_and_reported(): void
    {
        $request = $this->request(100, 'pressurized_gas', 3000);

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 90)]]],
            'trips' => [$this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 1000]), ['s1'])],
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJson(fn ($json) => $json->where('data.validation.errors', fn ($n) => $n >= 3)->etc());

        $codes = app(PlanConstraintChecker::class)->check(DistributionPlan::firstOrFail())->pluck('code');
        foreach (['QTY_MISMATCH', 'CAPACITY_EXCEEDED', 'CARGO_NOT_ELIGIBLE'] as $code) {
            $this->assertContains($code, $codes);
        }
    }

    public function test_structural_input_errors_are_rejected(): void
    {
        $request = $this->request();
        $other = $this->request();
        $notValidated = $this->request(status: 'in_review');
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($other, 10), $this->line($request, 0)]],
                ['key' => 's2', 'distribution_request_id' => $notValidated->id, 'planned_qty' => [$this->line($notValidated, 100)]],
                ['key' => 's3', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 5), $this->line($request, 5)]],
            ],
            'trips' => [$this->trip($vehicle, ['s1', 'nope'], null, [
                'stops' => [['role' => 'delivery', 'label' => 'X', 'request_location_id' => $other->locations->first()->id]],
            ])],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'shipments.0.planned_qty.1.qty',
        ]);

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($other, 10)]],
                ['key' => 's2', 'distribution_request_id' => $notValidated->id, 'planned_qty' => [$this->line($notValidated, 100)]],
                ['key' => 's3', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 5), $this->line($request, 5)]],
            ],
            'trips' => [$this->trip($vehicle, ['s1', 'nope'], null, [
                'stops' => [['role' => 'delivery', 'label' => 'X', 'request_location_id' => $other->locations->first()->id]],
            ])],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'shipments.0.planned_qty.0.request_item_id',
            'shipments.1.distribution_request_id',
            'shipments.2.planned_qty.1.request_item_id',
            'trips.0.shipment_keys.1',
            'trips.0.stops.0.request_location_id',
        ]);

        $this->assertSame(0, DistributionPlan::count());
    }

    public function test_one_driver_on_two_trips_is_a_constraint_finding_not_a_format_error(): void
    {
        $first = $this->request(100, weightKg: 500);
        $second = $this->request(100, weightKg: 500);
        $driver = CrewMember::factory()->create();

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $first->id, 'planned_qty' => [$this->line($first, 100)]],
                ['key' => 's2', 'distribution_request_id' => $second->id, 'planned_qty' => [$this->line($second, 100)]],
            ],
            'trips' => [
                $this->trip(Vehicle::factory()->create(), ['s1'], $driver),
                $this->trip(Vehicle::factory()->create(), ['s2'], $driver),
            ],
        ])->assertCreated()->assertJsonPath('data.validation.violations.0.code', 'CREW_DOUBLE_BOOKED');
    }

    public function test_duplicates_inside_one_trip_are_rejected(): void
    {
        $request = $this->request(100, weightKg: 500);
        $driver = CrewMember::factory()->create();
        $trip = $this->trip(Vehicle::factory()->create(), ['s1', 's1'], $driver);
        $trip['crew'][] = ['crew_member_id' => $driver->id, 'role' => 'helper'];

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$trip],
        ])->assertUnprocessable()->assertJsonValidationErrors(['trips.0.shipment_keys.1', 'trips.0.crew.1.crew_member_id']);
        $this->assertSame(0, DistributionPlan::count());
    }

    public function test_a_request_can_be_in_only_one_live_plan(): void
    {
        $request = $this->request();
        $payload = [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [],
        ];
        $this->actingAs($this->planner)->postJson('/api/v1/plans', $payload)->assertCreated();

        $this->actingAs($this->planner)->postJson('/api/v1/plans', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipments.0.distribution_request_id']);

        DistributionPlan::first()->update(['status' => 'cancelled']);
        $this->actingAs($this->planner)->postJson('/api/v1/plans', $payload)->assertCreated();
    }

    public function test_server_side_fields_cannot_be_injected(): void
    {
        $request = $this->request();
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'status' => 'active', 'version' => 9, 'code' => 'DP-HACK', 'created_by' => $manager->id, 'approved_by' => $manager->id,
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)], 'status' => 'delivered', 'code' => 'X']],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s1'], null, ['status' => 'completed', 'driver_id' => $manager->id])],
        ])->assertCreated();

        $plan = DistributionPlan::firstOrFail();
        $this->assertSame(['draft', 1, $this->planner->id, null], [$plan->status->value, $plan->version, $plan->created_by, $plan->approved_by]);
        $this->assertNotSame('DP-HACK', $plan->code);
        $this->assertSame('pending', Shipment::first()->status->value);
        $trip = Trip::first();
        $this->assertSame('draft', $trip->status->value);
        $this->assertNull($trip->driver_id, 'driver_id comes only from the crew row');
    }

    public function test_patch_replaces_a_draft_and_active_plans_are_immutable(): void
    {
        $request = $this->request();
        $created = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s1'])],
        ]);
        $id = $created->json('data.id');

        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$id}", [
            'expected_updated_at' => $created->json('data.updatedAt'),
            'notes' => 'Dipecah jadi dua',
            'shipments' => [
                ['key' => 'a', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 70)]],
                ['key' => 'b', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 30)]],
            ],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['a']), $this->trip(Vehicle::factory()->create(), ['b'], null, ['shift' => 'siang'])],
        ])->assertOk()->assertJsonCount(2, 'data.shipments')->assertJsonCount(2, 'data.trips')->assertJsonPath('data.notes', 'Dipecah jadi dua');

        $this->assertSame(2, Shipment::count());
        $this->assertSame(2, Trip::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'plan.updated', 'entity_id' => $id]);

        DistributionPlan::whereKey($id)->update(['status' => 'active']);
        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$id}", [
            'expected_updated_at' => DistributionPlan::find($id)->updated_at->toIso8601String(),
            'shipments' => [['key' => 'a', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [],
        ])->assertForbidden();
    }

    private function simplePlan(DistributionRequest $request): array
    {
        return $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'notes' => 'Catatan awal',
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 60)]],
                ['key' => 's2', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 40)]],
            ],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s1', 's2'])],
        ])->assertCreated()->json('data');
    }

    public function test_resaving_with_returned_keys_keeps_codes_and_reports_job_links(): void
    {
        $request = $this->request();
        $plan = $this->simplePlan($request);
        [$s1, $s2] = $plan['shipments'];
        $trip = $plan['trips'][0];
        $this->assertSame($s1['id'], $trip['jobs'][0]['shipmentId']);
        $this->assertSame($s1['key'], $trip['jobs'][0]['shipmentKey']);

        $resaved = $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$plan['id']}", [
            'expected_updated_at' => $plan['updatedAt'],
            'notes' => null,
            'shipments' => [
                ['key' => $s2['key'], 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 50)]],
                ['key' => $s1['key'], 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 50)]],
            ],
            'trips' => [$this->trip(Vehicle::factory()->create(), [$s2['key'], $s1['key']], null, ['key' => $trip['key']])],
        ])->assertOk()->json('data');

        $this->assertEqualsCanonicalizing([$s1['code'], $s2['code']], array_column($resaved['shipments'], 'code'), 'no code churn');
        $this->assertSame($trip['code'], $resaved['trips'][0]['code']);
        $this->assertSame($s2['code'], $resaved['trips'][0]['jobs'][0]['shipmentCode'], 'job order re-sequenced');
        $this->assertNull($resaved['notes'], 'notes: null clears');
        $this->assertSame(2, (int) DB::table('code_sequences')->where('prefix', 'SHP')->value('last_value'), 'no new SHP codes consumed');
    }

    public function test_stale_patch_is_refused_with_409(): void
    {
        $request = $this->request();
        $plan = $this->simplePlan($request);
        $document = [
            'expected_updated_at' => $plan['updatedAt'],
            'shipments' => [['key' => 'x', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [],
        ];

        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$plan['id']}", $document)->assertOk();
        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$plan['id']}", $document)->assertConflict()->assertJsonPath('error.code', 'CONFLICT');
        $this->actingAs($this->planner)->patchJson("/api/v1/plans/{$plan['id']}", array_diff_key($document, ['expected_updated_at' => 1]))
            ->assertUnprocessable()->assertJsonValidationErrors(['expected_updated_at']);
    }

    public function test_builder_rechecks_requests_inside_the_transaction(): void
    {
        $request = $this->request();
        $document = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => []];
        $builder = app(PlanBuilder::class);
        $builder->create($document, $this->planner);

        // Simulates the second of two concurrent requests that both passed form validation.
        try {
            $builder->create($document, $this->planner);
            $this->fail('request planned twice');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('sudah ada di rencana', $e->errors()['shipments'][0]);
        }

        $request->update(['status' => 'cancelled']);
        $this->expectException(ValidationException::class);
        $builder->create(['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 1)]]], 'trips' => []], $this->planner);
    }

    public function test_schedule_order_and_code_formats(): void
    {
        $request = $this->request();
        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s1'], null, [
                'scheduled_depart_at' => '2026-12-10 09:00:00', 'planned_arrival_at' => '2026-12-10 08:00:00', 'planned_return_at' => '2026-12-10 07:00:00',
            ])],
        ])->assertUnprocessable()->assertJsonValidationErrors(['trips.0.planned_arrival_at', 'trips.0.planned_return_at']);

        $plan = $this->simplePlan($request);
        $this->assertMatchesRegularExpression('/^DP-\d{6}$/', $plan['code']);
        $this->assertMatchesRegularExpression('/^SHP-\d{6}$/', $plan['shipments'][0]['code']);
        $this->assertMatchesRegularExpression('/^TRIP-\d{5}$/', $plan['trips'][0]['code']);
        $this->assertSame(['DR-000001', 'DR-000002'], [app(CodeSequence::class)->next('DR'), app(CodeSequence::class)->next('DR')]);
    }

    public function test_unusable_vehicle_and_inactive_crew_are_saved_and_reported(): void
    {
        $request = $this->request();

        $response = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$this->trip(Vehicle::factory()->maintenance()->create(), ['s1'], CrewMember::factory()->create(['is_active' => false]))],
        ])->assertCreated();

        $codes = collect($response->json('data.validation.violations'))->pluck('code');
        $this->assertContains('VEHICLE_BLOCKED', $codes);
        $this->assertContains('CREW_INACTIVE', $codes);
    }

    public function test_empty_trips_draft_shape(): void
    {
        $request = $this->request();

        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [],
        ])->assertCreated()
            ->assertJsonCount(0, 'data.trips')
            ->assertJsonPath('data.validation.violations.0.code', 'SHIPMENT_NOT_ON_TRIP');
    }

    public function test_access_by_role(): void
    {
        $request = $this->request();
        $payload = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => []];

        foreach (['distadmin@dms.local', 'superadmin@dms.local', 'driver@dms.local', 'helper@dms.local'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())->postJson('/api/v1/plans', $payload)->assertForbidden();
        }

        $id = $this->actingAs(User::where('email', 'manager@dms.local')->firstOrFail())->postJson('/api/v1/plans', $payload)->assertCreated()->json('data.id');

        foreach (['supervisor@dms.local', 'superadmin@dms.local', 'distadmin@dms.local'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail())->getJson("/api/v1/plans/{$id}")->assertOk();
        }
        $this->actingAs(User::where('email', 'driver@dms.local')->firstOrFail())->getJson("/api/v1/plans/{$id}")->assertForbidden();
        $this->actingAs($this->planner)->getJson('/api/v1/plans?status=draft')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->planner)->getJson('/api/v1/plans?status=bogus')->assertUnprocessable();
    }

    public function test_plan_detail_exposes_no_crew_pii(): void
    {
        $request = $this->request();
        $driver = CrewMember::factory()->create(['phone' => '0819999', 'license_no' => 'SIM-SECRET']);
        $id = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$this->trip(Vehicle::factory()->create(), ['s1'], $driver)],
        ])->json('data.id');

        $body = $this->actingAs(User::where('email', 'supervisor@dms.local')->firstOrFail())->getJson("/api/v1/plans/{$id}")->assertOk()->getContent();
        $this->assertStringNotContainsString('0819999', $body);
        $this->assertStringNotContainsString('SIM-SECRET', $body);
    }
}
