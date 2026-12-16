<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Constraints\ViolationCode;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-025: hard-constraint engine and cargo rule matrix API (FR-011/013/014/016, APR-0005 D-02/D-05). */
class ConstraintEngineTest extends TestCase
{
    use RefreshDatabase;

    private DistributionPlan $plan;

    private int $tripSeq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plan = DistributionPlan::factory()->create();
    }

    /** A request with one line of cargo; weight is the line total. */
    private function request(float $qty = 100, string $class = 'general', ?float $weightKg = 1500, array $attrs = []): DistributionRequest
    {
        $request = DistributionRequest::factory()->withCargo($qty, $class, $weightKg ?? 0)->create($attrs);

        if ($weightKg === null) {
            $request->items()->update(['weight_kg' => null]);
        }

        return $request->fresh(['items', 'locations']);
    }

    private function shipment(DistributionRequest $request, float $qty, int $seq = 1): Shipment
    {
        return Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
            'seq' => $seq,
            'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => $qty]],
        ]);
    }

    /** A fully assigned trip (vehicle, one driver, schedule) carrying the given shipments. */
    private function trip(?Vehicle $vehicle, array $shipments, array $attrs = [], ?CrewMember $driver = null): Trip
    {
        $trip = Trip::factory()->for($this->plan, 'plan')->create(array_merge([
            'code' => 'TRIP-T'.(++$this->tripSeq),
            'vehicle_id' => $vehicle?->id,
            'trip_date' => '2026-12-10',
            'shift' => 'pagi',
            'scheduled_depart_at' => '2026-12-10 07:00:00',
        ], $attrs));

        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => ($driver ?? CrewMember::factory()->create())->id, 'role' => 'driver']);

        foreach ($shipments as $i => $shipment) {
            TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id, 'seq' => $i + 1]);
        }

        return $trip;
    }

    /** @return Collection<int, string> */
    private function codes(?DistributionPlan $plan = null): Collection
    {
        return app(PlanConstraintChecker::class)->check(($plan ?? $this->plan)->fresh())->pluck('code');
    }

    private function errors(): Collection
    {
        return app(PlanConstraintChecker::class)->check($this->plan->fresh())->filter->isError()->pluck('code')->values();
    }

    public function test_split_60_40_on_two_eligible_trucks_is_clean(): void
    {
        $request = $this->request(100, 'pressurized_gas', 1500);
        $this->trip(Vehicle::factory()->gasCertified()->create(['capacity_weight_kg' => 1000]), [$this->shipment($request, 60, 1)]);
        $this->trip(Vehicle::factory()->gasCertified()->create(['capacity_weight_kg' => 1000]), [$this->shipment($request, 40, 2)]);

        $this->assertSame([], $this->codes()->all());
    }

    public function test_split_must_sum_to_the_requested_quantity(): void
    {
        $request = $this->request(100);
        $truck = Vehicle::factory()->create();
        $this->trip($truck, [$this->shipment($request, 60, 1)]);
        $this->trip(Vehicle::factory()->create(), [$this->shipment($request, 30, 2)]);

        $this->assertContains(ViolationCode::QTY_MISMATCH, $this->errors());
    }

    public function test_invalid_shipment_lines_are_errors(): void
    {
        $request = $this->request(100);
        $other = $this->request(5);
        $shipment = Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
            'planned_qty' => [
                ['request_item_id' => $request->items->first()->id, 'qty' => 100],
                ['request_item_id' => $other->items->first()->id, 'qty' => 5],
                ['request_item_id' => $request->items->first()->id, 'qty' => -1],
            ],
        ]);
        $this->trip(Vehicle::factory()->create(), [$shipment]);

        $this->assertSame(2, $this->errors()->filter(fn ($c) => $c === ViolationCode::INVALID_SHIPMENT_LINE)->count());
    }

    public function test_overweight_trip_is_blocked(): void
    {
        $request = $this->request(100, 'general', 1200);
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 1000]), [$this->shipment($request, 100)]);

        $this->assertContains(ViolationCode::CAPACITY_WEIGHT, $this->errors());
    }

    public function test_volume_over_capacity_is_blocked(): void
    {
        $request = $this->request(10, 'general', 100);
        $request->items()->update(['volume_m3' => 20]);
        $this->trip(Vehicle::factory()->create(['capacity_volume_m3' => 12]), [$this->shipment($request->fresh('items'), 10)]);

        $this->assertContains(ViolationCode::CAPACITY_VOLUME, $this->errors());
    }

    public function test_gas_on_a_vehicle_not_registered_for_it_is_blocked(): void
    {
        $request = $this->request(10, 'pressurized_gas', 100);
        $this->trip(Vehicle::factory()->create(['eligible_cargo' => ['general']]), [$this->shipment($request, 10)]);

        $this->assertContains(ViolationCode::CARGO_NOT_ELIGIBLE, $this->errors());
    }

    public function test_pressurized_and_liquid_gas_may_not_share_a_trip(): void
    {
        $truck = Vehicle::factory()->gasCertified()->create();
        $this->trip($truck, [
            $this->shipment($this->request(10, 'pressurized_gas', 100), 10),
            $this->shipment($this->request(10, 'liquid_gas', 100), 10),
        ]);

        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors());
    }

    public function test_general_and_fragile_may_share_a_trip(): void
    {
        $this->trip(Vehicle::factory()->create(), [
            $this->shipment($this->request(10, 'general', 100), 10),
            $this->shipment($this->request(10, 'fragile', 100), 10),
        ]);

        $this->assertSame([], $this->codes()->all());
    }

    public function test_rule_change_by_manager_lifts_the_block_and_is_audited(): void
    {
        $this->seed(DmsSeeder::class);
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $rule = CargoCompatibilityRule::forPair(CargoClass::PressurizedGas, CargoClass::Fragile)->firstOrFail();

        $truck = Vehicle::factory()->create(['eligible_cargo' => ['pressurized_gas', 'fragile']]);
        $this->trip($truck, [
            $this->shipment($this->request(10, 'pressurized_gas', 100), 10),
            $this->shipment($this->request(10, 'fragile', 100), 10),
        ]);
        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors());

        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => true, 'note' => 'Rak terpisah, belum ada persetujuan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['note']);
        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors(), 'hazard pair needs an HSE reference (APR-0006)');

        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => true, 'note' => 'Uji coba: rak terpisah, disetujui HSE-2026-001'])
            ->assertOk()
            ->assertJsonPath('data.isAllowed', true);

        $this->assertNotContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors());

        $log = AuditLog::where('action', 'cargo_rule.updated')->firstOrFail();
        $this->assertFalse($log->before['is_allowed']);
        $this->assertTrue($log->after['is_allowed']);
        $this->assertSame($manager->id, $rule->fresh()->updated_by);
    }

    public function test_warning_severity_rule_reports_a_warning_not_an_error(): void
    {
        CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::Hazardous)->update(['severity' => 'warning']);
        $truck = Vehicle::factory()->create(['eligible_cargo' => ['general', 'hazardous']]);
        $this->trip($truck, [
            $this->shipment($this->request(10, 'general', 100), 10),
            $this->shipment($this->request(10, 'hazardous', 100), 10),
        ]);

        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $this->codes());
        $this->assertNotContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors());
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_missing_pair_row_fails_closed(): void
    {
        CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::Fragile)->delete();
        $this->trip(Vehicle::factory()->create(), [
            $this->shipment($this->request(10, 'general', 100), 10),
            $this->shipment($this->request(10, 'fragile', 100), 10),
        ]);

        $this->assertContains(ViolationCode::CARGO_INCOMPATIBLE, $this->errors());
    }

    public function test_consolidating_four_requests_on_one_trip_within_capacity_is_clean(): void
    {
        $shipments = collect(range(1, 4))->map(fn () => $this->shipment($this->request(10, 'general', 400), 10))->all();
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 2000]), $shipments);

        $this->assertSame([], $this->codes()->all());
    }

    public function test_vehicle_double_booked_by_another_plan_or_inside_the_plan(): void
    {
        $truck = Vehicle::factory()->create();
        Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'vehicle_id' => $truck->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'code' => 'TRIP-OTHER']);
        $this->trip($truck, [$this->shipment($this->request(), 100)]);

        $this->assertContains(ViolationCode::VEHICLE_DOUBLE_BOOKED, $this->errors());

        $plan = DistributionPlan::factory()->create();
        $this->plan = $plan;
        $van = Vehicle::factory()->create();
        $this->trip($van, [$this->shipment($this->request(), 100)]);
        $this->trip($van, [$this->shipment($this->request(), 100)], ['shift' => null]);

        $this->assertContains(ViolationCode::VEHICLE_DOUBLE_BOOKED, $this->errors());
    }

    public function test_other_draft_plans_only_warn_about_shared_vehicle_and_crew(): void
    {
        $truck = Vehicle::factory()->create();
        $driver = CrewMember::factory()->create();
        $draftTrip = Trip::factory()->create(['vehicle_id' => $truck->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi']); // other plan is a draft
        TripCrew::create(['trip_id' => $draftTrip->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);

        $this->trip($truck, [$this->shipment($this->request(), 100)], [], $driver);

        $codes = $this->codes();
        $this->assertContains(ViolationCode::VEHICLE_TENTATIVELY_BOOKED, $codes);
        $this->assertContains(ViolationCode::CREW_TENTATIVELY_BOOKED, $codes);
        $this->assertSame([], $this->errors()->all(), 'APR-0007: drafts do not block');

        $draftTrip->plan->update(['status' => 'pending_approval']);
        $this->assertContains(ViolationCode::VEHICLE_DOUBLE_BOOKED, $this->errors(), 'submitted plans block');
        $this->assertContains(ViolationCode::CREW_DOUBLE_BOOKED, $this->errors());

        $draftTrip->plan->update(['status' => 'cancelled']);
        $this->assertSame([], $this->codes()->all(), 'cancelled plans hold nothing');
    }

    public function test_vehicle_in_maintenance_is_unavailable(): void
    {
        $this->trip(Vehicle::factory()->maintenance()->create(), [$this->shipment($this->request(), 100)]);

        $this->assertContains(ViolationCode::VEHICLE_UNAVAILABLE, $this->errors());
    }

    public function test_crew_double_booked_or_inactive(): void
    {
        $driver = CrewMember::factory()->create();
        $other = Trip::factory()->create(['plan_id' => DistributionPlan::factory()->active(), 'trip_date' => '2026-12-10', 'shift' => null]);
        TripCrew::create(['trip_id' => $other->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);

        $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(), 100)], [], $driver);
        $this->assertContains(ViolationCode::CREW_DOUBLE_BOOKED, $this->errors());

        $this->plan = DistributionPlan::factory()->create();
        $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(), 100)], [], CrewMember::factory()->create(['is_active' => false]));
        $this->assertContains(ViolationCode::CREW_INACTIVE, $this->errors());
    }

    public function test_cancelled_trips_do_not_hold_crew(): void
    {
        $driver = CrewMember::factory()->create();
        $other = Trip::factory()->create(['trip_date' => '2026-12-10', 'shift' => 'pagi', 'status' => 'cancelled']);
        TripCrew::create(['trip_id' => $other->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);

        $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(), 100)], [], $driver);

        $this->assertNotContains(ViolationCode::CREW_DOUBLE_BOOKED, $this->errors());
    }

    public function test_no_unassigned_job(): void
    {
        $request = $this->request();
        $this->shipment($request, 50, 1); // not on any trip
        $trip = $this->trip(null, [$this->shipment($request, 50, 2)], ['scheduled_depart_at' => null]);
        $trip->crew()->delete();
        $this->trip(Vehicle::factory()->create(), []);

        $errors = $this->errors();
        $this->assertSame([], array_values(array_diff(
            [ViolationCode::SHIPMENT_NOT_ON_TRIP, ViolationCode::TRIP_NO_VEHICLE, ViolationCode::TRIP_NO_DRIVER, ViolationCode::TRIP_NO_SCHEDULE, ViolationCode::TRIP_NO_JOBS],
            $errors->all(),
        )), 'violations the engine must report for an incomplete trip');
    }

    public function test_two_drivers_on_one_trip_is_an_error(): void
    {
        $trip = $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(), 100)]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']);

        $this->assertContains(ViolationCode::TRIP_MULTIPLE_DRIVERS, $this->errors());
    }

    public function test_time_window_and_deadline_are_warnings(): void
    {
        $request = $this->request(100, 'general', 500, ['needed_by' => '2026-12-10 09:00:00']);
        $delivery = $request->locations->firstWhere('role', 'delivery');
        $delivery->update(['time_window_start' => '08:00', 'time_window_end' => '12:00']);

        $trip = $this->trip(Vehicle::factory()->create(), [$this->shipment($request, 100)], ['planned_arrival_at' => '2026-12-10 14:00:00']);
        $trip->stops()->create(['seq' => 1, 'role' => 'delivery', 'label' => 'Customer A', 'request_location_id' => $delivery->id, 'planned_arrival_at' => '2026-12-10 14:00:00']);

        $all = $this->codes();
        $this->assertContains(ViolationCode::TIME_WINDOW_MISSED, $all);
        $this->assertContains(ViolationCode::DEADLINE_MISSED, $all);
        $this->assertSame([], $this->errors()->all(), 'warnings never block');
    }

    public function test_cargo_without_weight_blocks(): void
    {
        $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(10, 'general', null), 10)]);

        $this->assertSame([ViolationCode::WEIGHT_UNKNOWN], $this->errors()->all(), 'APR-0006: unknown weight is an error');
    }

    public function test_summary_counts_errors_and_warnings(): void
    {
        $late = $this->request(10, 'general', 50, ['needed_by' => '2026-12-10 06:00:00']);
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 10]), [$this->shipment($late, 10)]);

        $summary = app(PlanConstraintChecker::class)->summary($this->plan->fresh());

        $this->assertSame(1, $summary['errors']);   // CAPACITY_WEIGHT
        $this->assertSame(1, $summary['warnings']); // DEADLINE_MISSED
        $this->assertSame(['code', 'severity', 'message', 'entity', 'context'], array_keys($summary['violations'][0]));
    }

    public function test_partial_volume_data_warns_but_absent_volume_does_not(): void
    {
        $withVolume = $this->request(10, 'general', 100);
        $withVolume->items()->update(['volume_m3' => 1]);
        $this->trip(Vehicle::factory()->create(), [$this->shipment($withVolume->fresh('items'), 10), $this->shipment($this->request(10, 'general', 100), 10)]);

        $this->assertContains(ViolationCode::VOLUME_UNKNOWN, $this->codes());

        $this->plan = DistributionPlan::factory()->create();
        $this->trip(Vehicle::factory()->create(), [$this->shipment($this->request(10, 'general', 100), 10)]);
        $this->assertSame([], $this->codes()->all());
    }

    public function test_cancelled_trips_and_shipments_take_no_part(): void
    {
        $request = $this->request(100);
        $live = $this->shipment($request, 100, 1);
        $this->trip(Vehicle::factory()->create(), [$live]);
        $cancelledTrip = $this->trip(null, [], ['status' => 'cancelled', 'scheduled_depart_at' => null]);
        $cancelledTrip->crew()->delete();
        Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
            'seq' => 2, 'status' => 'cancelled', 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 40]],
        ]);

        $this->assertSame([], $this->codes()->all());
    }

    public function test_shipment_on_two_active_trips_is_an_error(): void
    {
        $shipment = $this->shipment($this->request(), 100);
        $this->trip(Vehicle::factory()->create(), [$shipment]);
        $this->trip(Vehicle::factory()->create(), [$shipment]);

        $this->assertContains(ViolationCode::SHIPMENT_ON_MULTIPLE_TRIPS, $this->errors());
    }

    public function test_duplicate_or_malformed_lines_are_invalid_and_not_double_counted(): void
    {
        $request = $this->request(100, 'general', 1000);
        $itemId = $request->items->first()->id;
        $shipment = Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
            'planned_qty' => [['request_item_id' => $itemId, 'qty' => 100], ['request_item_id' => $itemId, 'qty' => 100], 'garbage', ['request_item_id' => ['x'], 'qty' => 1]],
        ]);
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 1500]), [$shipment]);

        $errors = $this->errors();
        $this->assertSame(3, $errors->filter(fn ($c) => $c === ViolationCode::INVALID_SHIPMENT_LINE)->count());
        $this->assertNotContains(ViolationCode::QTY_MISMATCH, $errors, 'only the first line counts');
        $this->assertNotContains(ViolationCode::CAPACITY_WEIGHT, $errors, '1000 kg, not 2000');
    }

    public function test_output_order_is_stable(): void
    {
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 1]), [$this->shipment($this->request(), 100)], ['scheduled_depart_at' => '2026-12-10 09:00:00']);
        $this->trip(Vehicle::factory()->create(['capacity_weight_kg' => 1]), [$this->shipment($this->request(), 100)], ['scheduled_depart_at' => '2026-12-10 07:00:00']);

        $first = app(PlanConstraintChecker::class)->check($this->plan->fresh())->map(fn ($v) => $v->entityCode.':'.$v->code)->all();
        $second = app(PlanConstraintChecker::class)->check($this->plan->fresh())->map(fn ($v) => $v->entityCode.':'.$v->code)->all();

        $this->assertSame($first, $second);
        $this->assertSame('TRIP-T2:'.ViolationCode::CAPACITY_WEIGHT, $first[0], 'earlier departure first');
    }

    public function test_deadline_warning_once_per_request_and_window_without_start(): void
    {
        $request = $this->request(100, 'general', 500, ['needed_by' => '2026-12-10 06:00:00']);
        $delivery = $request->locations->firstWhere('role', 'delivery');
        $delivery->update(['time_window_start' => null, 'time_window_end' => '10:00']);
        $trip = $this->trip(Vehicle::factory()->create(), [$this->shipment($request, 60, 1), $this->shipment($request, 40, 2)]);
        $trip->stops()->create(['seq' => 1, 'role' => 'delivery', 'label' => 'Customer A', 'request_location_id' => $delivery->id, 'planned_arrival_at' => '2026-12-10 11:00:00']);

        $codes = $this->codes();
        $this->assertSame(1, $codes->filter(fn ($c) => $c === ViolationCode::DEADLINE_MISSED)->count());
        $this->assertContains(ViolationCode::TIME_WINDOW_MISSED, $codes);
    }

    public function test_rule_governance_per_apr_0006(): void
    {
        $this->seed(DmsSeeder::class);
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $mixable = CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::Fragile)->firstOrFail();
        $gas = CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::LiquidGas)->firstOrFail();

        // Hazard pair: downgrade to warning needs HSE reference.
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$gas->id}", ['severity' => 'warning', 'note' => 'Diturunkan sementara saja'])
            ->assertUnprocessable();

        // Sign-off needs HSE reference.
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$mixable->id}", ['is_provisional' => false, 'note' => 'Sudah dicek tim gudang'])
            ->assertUnprocessable();
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$mixable->id}", ['is_provisional' => false, 'note' => 'Disetujui HSE-2026-014'])
            ->assertOk()->assertJsonPath('data.isProvisional', false);

        // Changing an approved decision without HSE reference makes it provisional again (non-hazard pair: allowed).
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$mixable->id}", ['is_allowed' => false, 'note' => 'Sementara dipisah karena kemasan rusak'])
            ->assertOk()->assertJsonPath('data.isAllowed', false)->assertJsonPath('data.isProvisional', true);

        // Same change with an HSE reference keeps the sign-off.
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$mixable->id}", ['is_allowed' => true, 'is_provisional' => false, 'note' => 'Kembali diizinkan, HSE-2026-015'])
            ->assertOk()->assertJsonPath('data.isProvisional', false);

        $last = AuditLog::where('action', 'cargo_rule.updated')->latest('created_at')->latest('id')->first();
        $this->assertArrayHasKey('hse_reference', $last->after);
    }

    public function test_cargo_rules_api_permissions_and_validation(): void
    {
        $this->seed(DmsSeeder::class);
        $rule = CargoCompatibilityRule::query()->firstOrFail();
        $planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $admin = User::where('email', 'superadmin@dms.local')->firstOrFail();
        $manager = User::where('email', 'manager@dms.local')->firstOrFail();

        $this->actingAs($planner)->getJson('/api/v1/cargo-rules')->assertOk()->assertJsonCount(10, 'data');
        $this->actingAs($planner)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => true, 'note' => 'Planner mencoba ubah'])->assertForbidden();
        $this->actingAs($admin)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => true, 'note' => 'Admin mencoba ubah'])->assertForbidden();
        $this->actingAs(User::where('email', 'distadmin@dms.local')->firstOrFail())->getJson('/api/v1/cargo-rules')->assertOk(); // the four web roles read (SP §5.1a)
        $this->actingAs(User::where('email', 'driver@dms.local')->firstOrFail())->getJson('/api/v1/cargo-rules')->assertForbidden();

        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['is_allowed' => true])
            ->assertUnprocessable()->assertJsonValidationErrors(['note']);
        $this->actingAs($manager)->patchJson("/api/v1/cargo-rules/{$rule->id}", ['class_a' => 'general', 'note' => 'Mencoba ganti pasangan'])
            ->assertOk()->assertJsonPath('data.pair', [$rule->class_a->value, $rule->class_b->value]);

        $this->actingAs($manager)->postJson('/api/v1/cargo-rules', [])->assertMethodNotAllowed();
        $this->actingAs($manager)->deleteJson("/api/v1/cargo-rules/{$rule->id}")->assertMethodNotAllowed();
    }
}
