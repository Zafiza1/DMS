<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * T-034: Gherkin lines of backlog §3 (T-024..T-028) and §7a rows that were only covered at engine level or not at
 * all, proven end to end over HTTP: validate -> submit -> approve. See docs/testing/T-034-TRACEABILITY.md.
 */
class PlanGherkinGapsTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private User $manager;

    private User $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->fleet = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    private function dr(float $qty = 100, string $class = 'general', float $weightKg = 500): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo($qty, $class, $weightKg)->create(['status' => 'validated'])->fresh(['items', 'locations']);
    }

    private function line(DistributionRequest $request, float $qty): array
    {
        return ['request_item_id' => $request->items->first()->id, 'qty' => $qty];
    }

    /** @param  string[]  $keys */
    private function tripDoc(?Vehicle $vehicle, array $keys, ?CrewMember $driver = null, array $overrides = []): array
    {
        return array_merge([
            'vehicle_id' => $vehicle?->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
            'crew' => [['crew_member_id' => ($driver ?? CrewMember::factory()->create())->id, 'role' => 'driver']],
            'shipment_keys' => $keys, 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
        ], $overrides);
    }

    /** @param  array<string, mixed>  $document */
    private function create(array $document): string
    {
        return $this->actingAs($this->planner)->postJson('/api/v1/plans', $document)->assertCreated()->json('data.id');
    }

    /** @return list<string> codes of the plan's findings as the planner sees them via validate */
    private function validated(string $planId, string $severity): array
    {
        $violations = $this->actingAs($this->planner)->postJson("/api/v1/plans/{$planId}/validate")->assertOk()->json('data.violations');

        return collect($violations)->where('severity', $severity)->pluck('code')->values()->all();
    }

    private function approve(string $planId): void
    {
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$planId}/approve", [
            'expected_updated_at' => DistributionPlan::findOrFail($planId)->updated_at->toIso8601String(),
        ])->assertOk();
    }

    /** @return array<string, array{0: string, 1: string}> scenario, expected code (backlog §3 T-025 outline rows) */
    public static function unsafeAssignments(): array
    {
        return [
            'Truk-01 (cap 1000 kg) with 1200 kg general' => ['overweight', 'CAPACITY_EXCEEDED'],
            'Pickup (eligible: general) with pressurized_gas' => ['pickup_gas', 'CARGO_NOT_ELIGIBLE'],
            'Truk-01 (eligible: all) with pressurized_gas + liquid_gas on one trip' => ['mixed_gases', 'CARGO_INCOMPATIBLE'],
            'Truk-01 already on TRIP-002 same date/shift' => ['vehicle_booked', 'VEHICLE_DOUBLE_BOOKED'],
            'Truk-02 with driver D1 already on TRIP-002 same shift' => ['crew_booked', 'CREW_DOUBLE_BOOKED'],
        ];
    }

    #[DataProvider('unsafeAssignments')]
    public function test_unsafe_assignment_is_an_error_in_validate_and_blocks_submit_with_422(string $scenario, string $code): void
    {
        $other = static fn (array $attrs) => Trip::factory()->create($attrs + [
            'plan_id' => DistributionPlan::factory()->active(), 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-002',
        ]);

        switch ($scenario) {
            case 'overweight':
                $request = $this->dr(100, 'general', 1200);
                $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 1000]);
                $doc = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => [$this->tripDoc($vehicle, ['s1'])]];
                break;
            case 'pickup_gas':
                $request = $this->dr(10, 'pressurized_gas', 100);
                $vehicle = Vehicle::factory()->create(['eligible_cargo' => ['general']]);
                $doc = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 10)]]], 'trips' => [$this->tripDoc($vehicle, ['s1'])]];
                break;
            case 'mixed_gases':
                $a = $this->dr(10, 'pressurized_gas', 100);
                $b = $this->dr(10, 'liquid_gas', 100);
                $vehicle = Vehicle::factory()->create(['eligible_cargo' => ['general', 'fragile', 'pressurized_gas', 'liquid_gas', 'hazardous']]);
                $doc = ['shipments' => [
                    ['key' => 'a', 'distribution_request_id' => $a->id, 'planned_qty' => [$this->line($a, 10)]],
                    ['key' => 'b', 'distribution_request_id' => $b->id, 'planned_qty' => [$this->line($b, 10)]],
                ], 'trips' => [$this->tripDoc($vehicle, ['a', 'b'])]];
                break;
            case 'vehicle_booked':
                $request = $this->dr();
                $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
                $other(['vehicle_id' => $vehicle->id]);
                $doc = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => [$this->tripDoc($vehicle, ['s1'])]];
                break;
            case 'crew_booked':
                $request = $this->dr();
                $driver = CrewMember::factory()->create();
                $busy = $other(['vehicle_id' => Vehicle::factory()->create()->id]);
                TripCrew::create(['trip_id' => $busy->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);
                $doc = ['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
                    'trips' => [$this->tripDoc(Vehicle::factory()->create(['capacity_weight_kg' => 2000]), ['s1'], $driver)]];
                break;
        }

        $id = $this->create($doc);

        $this->assertContains($code, $this->validated($id, 'error'));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJson(fn ($json) => $json->where('validation.violations', fn ($violations) => collect($violations)->contains(fn ($v) => $v['code'] === $code && $v['severity'] === 'error'))->etc());
        $this->assertSame('draft', DistributionPlan::findOrFail($id)->status->value);
    }

    /** @return array<string, array{0: float, 1: float}> */
    public static function brokenSplits(): array
    {
        return ['sums to 90' => [60, 30], 'sums to 110' => [60, 50]];
    }

    #[DataProvider('brokenSplits')]
    public function test_a_split_that_does_not_sum_to_the_request_is_qty_mismatch_and_submit_is_rejected(float $first, float $second): void
    {
        $request = $this->dr(100);
        $id = $this->create([
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, $first)]],
                ['key' => 's2', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, $second)]],
            ],
            'trips' => [$this->tripDoc(Vehicle::factory()->create(), ['s1']), $this->tripDoc(Vehicle::factory()->create(), ['s2'], null, ['shift' => 'siang'])],
        ]);

        $this->assertContains('QTY_MISMATCH', $this->validated($id, 'error'));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'QTY_MISMATCH');
    }

    public function test_a_clean_60_40_split_validates_without_findings_and_can_be_submitted(): void
    {
        $request = $this->dr(100, 'general', 600);
        $id = $this->create([
            'shipments' => [
                ['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 60)]],
                ['key' => 's2', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 40)]],
            ],
            'trips' => [$this->tripDoc(Vehicle::factory()->create(), ['s1']), $this->tripDoc(Vehicle::factory()->create(), ['s2'], null, ['shift' => 'siang'])],
        ]);

        $summary = $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/validate")->assertOk()->json('data');
        $this->assertSame(['errors' => 0, 'warnings' => 0, 'violations' => []], ['errors' => $summary['errors'], 'warnings' => $summary['warnings'], 'violations' => $summary['violations']]);

        $shipments = Shipment::where('plan_id', $id)->orderBy('seq')->get();
        $this->assertCount(2, $shipments);
        $this->assertSame([60.0, 40.0], $shipments->map(fn (Shipment $s) => (float) $s->planned_qty[0]['qty'])->all());
        $this->assertSame([$request->id], $shipments->pluck('distribution_request_id')->unique()->values()->all());
        $this->assertSame(2, TripJob::whereIn('shipment_id', $shipments->pluck('id'))->distinct()->count('trip_id'));

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk()->assertJsonPath('data.status', 'pending_approval');
    }

    public function test_time_window_miss_is_a_warning_and_submit_is_allowed_only_after_acknowledgement(): void
    {
        $request = $this->dr(100, 'general', 500);
        $delivery = $request->locations->firstWhere('role', 'delivery');
        $delivery->update(['time_window_start' => '08:00', 'time_window_end' => '12:00']);

        $id = $this->create([
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]],
            'trips' => [$this->tripDoc(Vehicle::factory()->create(), ['s1'], null, ['stops' => [
                ['role' => 'depot', 'label' => 'Gudang'],
                ['role' => 'delivery', 'label' => 'Customer A', 'request_location_id' => $delivery->id, 'planned_arrival_at' => '2026-12-10 14:00:00'],
                ['role' => 'depot', 'label' => 'Gudang'],
            ]])],
        ]);

        $this->assertSame([], $this->validated($id, 'error'));
        $this->assertContains('TIME_WINDOW_MISSED', $this->validated($id, 'warning'));

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.errors', 0);
        $this->assertSame('draft', DistributionPlan::findOrFail($id)->status->value);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit", ['acknowledge_warnings' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'pending_approval');

        $audit = AuditLog::where('action', 'plan.submitted')->where('entity_id', $id)->firstOrFail();
        $this->assertContains('TIME_WINDOW_MISSED', $audit->after['acknowledged_warnings'], 'the acknowledgement is audited');

        // The warning does not stop the manager either: errors block approval, warnings do not.
        $this->approve($id);
        $this->assertSame('active', DistributionPlan::findOrFail($id)->status->value);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> trip overrides, expected code (FR-011/FR-018) */
    public static function unassignedJobs(): array
    {
        return [
            'no driver' => [['crew' => []], 'TRIP_NO_DRIVER'],
            'no vehicle' => [['vehicle_id' => null], 'TRIP_NO_VEHICLE'],
            'no schedule' => [['scheduled_depart_at' => null], 'TRIP_NO_SCHEDULE'],
        ];
    }

    /** @param  array<string, mixed>  $overrides */
    #[DataProvider('unassignedJobs')]
    public function test_a_trip_without_driver_vehicle_or_schedule_cannot_be_submitted(array $overrides, string $code): void
    {
        $request = $this->dr();
        $vehicle = ($overrides['vehicle_id'] ?? 1) === null ? null : Vehicle::factory()->create();
        $trip = $this->tripDoc($vehicle, ['s1'], null, $overrides);
        $id = $this->create(['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => [$trip]]);

        $this->assertContains($code, $this->validated($id, 'error'));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', $code);

        $plan = DistributionPlan::findOrFail($id);
        $this->assertSame('draft', $plan->status->value);
        $this->assertNull($plan->submitted_by);
        $this->assertSame('validated', $request->fresh()->status->value);
    }

    public function test_four_consolidated_requests_become_planned_together_and_keep_independent_statuses(): void
    {
        $requests = collect(range(1, 4))->map(fn () => $this->dr(10, 'general', 300));
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $id = $this->create([
            'shipments' => $requests->map(fn ($r, $i) => ['key' => "s{$i}", 'distribution_request_id' => $r->id, 'planned_qty' => [$this->line($r, 10)]])->all(),
            'trips' => [$this->tripDoc($vehicle, ['s0', 's1', 's2', 's3'], null, ['stops' => [
                ['role' => 'depot', 'label' => 'Gudang'],
                ['role' => 'delivery', 'label' => 'DR-1', 'request_location_id' => $requests[0]->locations->firstWhere('role', 'delivery')->id],
                ['role' => 'delivery', 'label' => 'DR-2', 'request_location_id' => $requests[1]->locations->firstWhere('role', 'delivery')->id],
                ['role' => 'delivery', 'label' => 'DR-3', 'request_location_id' => $requests[2]->locations->firstWhere('role', 'delivery')->id],
                ['role' => 'pickup', 'label' => 'DR-4 pickup'],
                ['role' => 'depot', 'label' => 'Gudang'],
            ]])],
        ]);

        $trip = Trip::where('plan_id', $id)->with(['jobs', 'stops'])->firstOrFail();
        $this->assertCount(4, $trip->jobs);
        $stops = $trip->stops->sortBy('seq')->values();
        $this->assertSame('Gudang', $stops->first()->label);
        $this->assertSame('Gudang', $stops->last()->label);
        $this->assertSame(['DR-1', 'DR-2', 'DR-3', 'DR-4 pickup'], $stops->slice(1, 4)->pluck('label')->all());
        $this->assertSame([], $this->validated($id, 'error'));

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->assertSame(['validated'], $requests->map(fn ($r) => $r->fresh()->status->value)->unique()->values()->all(), 'not planned before approval');

        $this->approve($id);
        $this->assertSame(['planned'], $requests->map(fn ($r) => $r->fresh()->status->value)->unique()->values()->all(), 'all four DRs planned together');

        // Each DR keeps its own status afterwards: cancelling one does not drag the others.
        $requests[1]->fresh()->update(['status' => 'cancelled']);
        $this->assertSame(['planned', 'cancelled', 'planned', 'planned'], $requests->map(fn ($r) => $r->fresh()->status->value)->all());
    }

    public function test_a_vehicle_in_maintenance_is_unavailable_and_cannot_be_assigned_to_a_submitted_plan(): void
    {
        $request = $this->dr();
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $id = $this->create(['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => [$this->tripDoc($vehicle, ['s1'])]]);
        $this->assertSame([], $this->validated($id, 'error'));

        $this->actingAs($this->fleet)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'maintenance', 'from' => '2026-12-01'])->assertOk();

        $this->actingAs($this->planner)->getJson("/api/v1/vehicles/{$vehicle->id}/availability?date=2026-12-10&shift=pagi")
            ->assertOk()->assertJsonPath('data.available', false)->assertJsonPath('data.vehicleStatus', 'maintenance');
        $this->assertContains('VEHICLE_UNAVAILABLE', $this->validated($id, 'error'));
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")
            ->assertUnprocessable()
            ->assertJsonPath('validation.violations.0.code', 'VEHICLE_UNAVAILABLE');

        // The same vehicle back in service makes the plan submittable again.
        $this->actingAs($this->fleet)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available'])->assertOk();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
    }

    public function test_every_plan_and_change_decision_is_audited_with_the_acting_user(): void
    {
        $request = $this->dr();
        $vehicle = Vehicle::factory()->create(['capacity_weight_kg' => 2000]);
        $replacement = Vehicle::factory()->create(['capacity_weight_kg' => 3000]);
        $id = $this->create(['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => [$this->tripDoc($vehicle, ['s1'])]]);

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/reject", ['note' => 'Perlu revisi jadwal'])->assertOk();
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/submit")->assertOk();
        // R-5: the Manager who rejected cannot approve the resubmission; a second Manager does.
        $approver = User::factory()->create(['is_active' => true]);
        $approver->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());
        $this->actingAs($approver)->postJson("/api/v1/plans/{$id}/approve", [
            'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
        ])->assertOk();

        $tripId = Trip::where('plan_id', $id)->firstOrFail()->id;
        $change = fn () => $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/changes", [
            'kind' => 'vehicle', 'reason' => 'Truk utama masuk bengkel', 'base_version' => DistributionPlan::findOrFail($id)->version,
            'trips' => [['trip_id' => $tripId, 'vehicle_id' => $replacement->id]],
        ])->assertCreated()->json('data.id');

        $withdrawn = $change();
        $this->actingAs($this->planner)->postJson("/api/v1/plan-changes/{$withdrawn}/cancel")->assertOk();
        $rejected = $change();
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$rejected}/reject", ['note' => 'Tidak disetujui'])->assertOk();
        $approved = $change();
        $this->actingAs($this->manager)->postJson("/api/v1/plan-changes/{$approved}/approve")->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/plans/{$id}/cancel", ['note' => 'Batal setelah perubahan'])->assertOk();

        $expected = [
            ['plan.created', $id, $this->planner],
            ['plan.submitted', $id, $this->planner],
            ['plan.rejected', $id, $this->manager],
            ['plan.approved', $id, $approver],
            ['plan_change.requested', $withdrawn, $this->planner],
            ['plan_change.cancelled', $withdrawn, $this->planner],
            ['plan_change.rejected', $rejected, $this->manager],
            ['plan_change.approved', $approved, $this->manager],
            ['plan.changed', $id, $this->manager],
            ['plan.cancelled', $id, $this->manager],
        ];

        foreach ($expected as [$action, $entityId, $actor]) {
            $this->assertTrue(
                AuditLog::where('action', $action)->where('entity_id', $entityId)->where('actor_user_id', $actor->id)->exists(),
                "audit row {$action} by {$actor->email} for {$entityId}"
            );
        }
    }

    public function test_the_validate_endpoint_is_rate_limited(): void
    {
        $request = $this->dr();
        $id = $this->create(['shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [$this->line($request, 100)]]], 'trips' => []]);

        // The limiter is shared by the user's throttled routes (60 per minute here), so count what got through.
        $this->actingAs($this->planner);
        $ok = 0;
        foreach (range(1, 70) as $_) {
            $status = $this->postJson("/api/v1/plans/{$id}/validate")->getStatusCode();
            if ($status === 429) {
                break;
            }
            $this->assertSame(200, $status);
            $ok++;
        }

        $this->assertGreaterThanOrEqual(50, $ok);
        $this->assertLessThanOrEqual(60, $ok);
        $this->postJson("/api/v1/plans/{$id}/validate")->assertStatus(429);
    }
}
