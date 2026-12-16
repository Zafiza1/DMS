<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Constraints\ViolationCode;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

/** T-091 (CR-0002): blocking capacity check on weight, volume and floor area (vehicle 4000 kg, 12 m3, 8 m2). */
class ThreeDimensionCapacityTest extends TestCase
{
    use RefreshDatabase;

    private DistributionPlan $plan;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->plan = DistributionPlan::factory()->create();
    }

    private function vehicle(array $over = []): Vehicle
    {
        return Vehicle::factory()->create($over + ['capacity_weight_kg' => 4000, 'capacity_volume_m3' => 12, 'capacity_deck_area_m2' => 8]);
    }

    private function request(float $kg, float $m3, float $m2, float $qty = 100): DistributionRequest
    {
        $request = DistributionRequest::factory()->withCargo($qty)->create();
        $request->forceFill(['cargo_weight_kg' => $kg, 'cargo_volume_m3' => $m3, 'cargo_area_m2' => $m2])->save();

        return $request->fresh(['items', 'locations']);
    }

    private function trip(?Vehicle $vehicle, array $shipments): Trip
    {
        $trip = Trip::factory()->for($this->plan, 'plan')->create([
            'code' => 'TRIP-C'.(++$this->seq), 'vehicle_id' => $vehicle?->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
        ]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']);
        foreach ($shipments as $i => $shipment) {
            TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id, 'seq' => $i + 1]);
        }

        return $trip;
    }

    private function shipment(DistributionRequest $request, float $qty, int $seq = 1): Shipment
    {
        return Shipment::factory()->for($this->plan, 'plan')->for($request, 'request')->create([
            'seq' => $seq, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => $qty]],
        ]);
    }

    /** @return Collection<int, ConstraintViolation> */
    private function check(): Collection
    {
        return app(PlanConstraintChecker::class)->check($this->plan->fresh());
    }

    /** @return list<string> */
    private function exceeded(): array
    {
        $violation = $this->check()->firstWhere('code', ViolationCode::CAPACITY_EXCEEDED);

        return $violation === null ? [] : array_column($violation->context['details'], 'dimension');
    }

    public function test_boundary_equal_ok(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(4000, 12, 8), 100)]);

        $this->assertSame([], $this->check()->filter->isError()->pluck('code')->all());
    }

    public function test_over_weight(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(4001, 12, 8), 100)]);

        $this->assertSame(['weight'], $this->exceeded());
    }

    public function test_over_volume(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(3000, 12.1, 8), 100)]);

        $this->assertSame(['volume'], $this->exceeded());
    }

    public function test_over_area(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(3000, 10, 8.1), 100)]);

        $this->assertSame(['area'], $this->exceeded());
    }

    public function test_several_dimensions(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(4500, 13, 9), 100)]);

        $violation = $this->check()->firstWhere('code', ViolationCode::CAPACITY_EXCEEDED);
        $this->assertSame(['weight', 'volume', 'area'], array_column($violation->context['details'], 'dimension'));
        $this->assertSame(4500.0, $violation->context['details'][0]['load']);
        $this->assertSame(4000.0, $violation->context['details'][0]['capacity']);
        $this->assertTrue($violation->isError());
    }

    public function test_loads_of_several_requests_on_one_trip_are_summed(): void
    {
        $this->trip($this->vehicle(), [$this->shipment($this->request(2500, 1, 1), 100), $this->shipment($this->request(1600, 1, 1), 100, 2)]);

        $this->assertSame(['weight'], $this->exceeded());
    }

    public function test_vehicle_value_missing(): void
    {
        $this->trip($this->vehicle(['capacity_deck_area_m2' => null, 'capacity_volume_m3' => null]), [$this->shipment($this->request(100, 1, 1), 100)]);

        $violation = $this->check()->firstWhere('code', ViolationCode::VEHICLE_CAPACITY_MISSING);
        $this->assertNotNull($violation);
        $this->assertSame(['volume', 'area'], $violation->context['dimensions']);
        $this->assertTrue($violation->isError());
        $this->assertSame([], $this->exceeded(), 'a missing capacity is not "exceeded"');
    }

    public function test_request_without_dimensions_is_an_error(): void
    {
        $request = $this->request(100, 1, 1);
        $request->forceFill(['cargo_area_m2' => null])->save();
        $this->trip($this->vehicle(), [$this->shipment($request->fresh('items'), 100)]);

        $violation = $this->check()->firstWhere('code', ViolationCode::CARGO_DIMENSIONS_REQUIRED);
        $this->assertSame(['area'], $violation->context['dimensions']);
    }

    public function test_uneven_multi_line_request_is_not_undercounted(): void
    {
        $request = $this->request(1000, 6, 4, 10);
        $request->items()->create(['line_no' => 2, 'direction' => 'outbound', 'description' => 'Ringan', 'qty' => 10, 'uom' => 'unit', 'cargo_class' => 'general']);
        $request = $request->fresh(['items', 'locations']);
        // Only line 1 (the heavy one, 100% of it) is carried: a plain mean would count 50% = 500 kg.
        $this->trip($this->vehicle(['capacity_weight_kg' => 600]), [$this->shipment($request, 10)]);

        $this->assertSame(['weight'], $this->exceeded());
    }

    public function test_split_shares_sum(): void
    {
        $request = $this->request(1000, 6, 4, 10);
        $first = $this->shipment($request, 3);
        $second = $this->shipment($request, 7, 2);
        // 30% of 1000 kg on a 250 kg truck fails, 70% of it on a 1000 kg truck passes: shares follow the quantity.
        $this->trip($this->vehicle(['capacity_weight_kg' => 250]), [$first]);
        $this->trip($this->vehicle(['capacity_weight_kg' => 700]), [$second]);

        $details = $this->check()->firstWhere('code', ViolationCode::CAPACITY_EXCEEDED)->context['details'];
        $this->assertSame([['dimension' => 'weight', 'unit' => 'kg', 'load' => 300.0, 'capacity' => 250.0]], $details);
        $this->assertSame(1, $this->check()->where('code', ViolationCode::CAPACITY_EXCEEDED)->count(), '70% = 700 kg is equal to the limit');
    }
}
