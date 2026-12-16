<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-022: planning tables (DATABASE-SCHEMA v0.3) and the strict default cargo rules (APR-0005 D-05). */
#[Group('pg-owner')]
class PlanningSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_strict_default_cargo_matrix_is_seeded_by_the_migration(): void
    {
        // 5 classes → 10 unordered pairs, all provisional; only general + fragile may mix.
        $this->assertSame(10, CargoCompatibilityRule::where('is_provisional', true)->count());
        $this->assertSame(1, CargoCompatibilityRule::where('is_allowed', true)->count());
        $this->assertTrue(CargoCompatibilityRule::allows(CargoClass::General, CargoClass::Fragile));
        $this->assertTrue(CargoCompatibilityRule::allows(CargoClass::Fragile, CargoClass::General), 'order-insensitive');
        $this->assertFalse(CargoCompatibilityRule::allows(CargoClass::PressurizedGas, CargoClass::LiquidGas));
        $this->assertFalse(CargoCompatibilityRule::allows(CargoClass::General, CargoClass::Hazardous));
        $this->assertTrue(CargoCompatibilityRule::allows(CargoClass::LiquidGas, CargoClass::LiquidGas), 'same class always mixes');
    }

    public function test_every_pair_of_cargo_classes_has_a_rule_row(): void
    {
        // Guards fail-closed design: adding a CargoClass case without its pair rows fails this test.
        $classes = CargoClass::cases();

        foreach ($classes as $i => $a) {
            foreach (array_slice($classes, $i + 1) as $b) {
                $this->assertTrue(CargoCompatibilityRule::forPair($a, $b)->exists(), "missing rule for {$a->value} + {$b->value}");
            }
        }
    }

    public function test_missing_pair_is_forbidden(): void
    {
        CargoCompatibilityRule::forPair(CargoClass::General, CargoClass::Fragile)->delete();

        $this->assertFalse(CargoCompatibilityRule::allows(CargoClass::General, CargoClass::Fragile));
    }

    public function test_rule_pairs_are_normalised_on_save(): void
    {
        $rule = CargoCompatibilityRule::forPair(CargoClass::Hazardous, CargoClass::Fragile)->first();
        $rule->update(['class_a' => 'hazardous', 'class_b' => 'fragile', 'is_allowed' => true]);

        $this->assertSame(CargoClass::Fragile, $rule->fresh()->class_a);
        $this->assertTrue(CargoCompatibilityRule::allows(CargoClass::Hazardous, CargoClass::Fragile));
    }

    public function test_cargo_rule_pair_is_unique_in_either_order(): void
    {
        $this->expectException(UniqueConstraintViolationException::class);
        CargoCompatibilityRule::create(['class_a' => 'pressurized_gas', 'class_b' => 'liquid_gas']);
    }

    public function test_one_request_splits_into_two_shipments_on_two_trips(): void
    {
        $request = DistributionRequest::factory()->withCargo(100, 'pressurized_gas')->create();
        $itemId = $request->items()->value('id');
        $plan = DistributionPlan::factory()->create();

        $first = Shipment::factory()->for($plan, 'plan')->for($request, 'request')->create([
            'seq' => 1, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 60]],
        ]);
        $second = Shipment::factory()->for($plan, 'plan')->for($request, 'request')->create([
            'seq' => 2, 'planned_qty' => [['request_item_id' => $itemId, 'qty' => 40]],
        ]);

        foreach ([$first, $second] as $shipment) {
            $trip = Trip::factory()->for($plan, 'plan')->for(Vehicle::factory()->gasCertified())->create();
            TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => 1]);
        }

        $this->assertSame(2, Shipment::where('distribution_request_id', $request->id)->count());
        $this->assertSame(100.0, $first->plannedQtyFor($itemId) + $second->fresh()->plannedQtyFor($itemId));
        $this->assertSame(0.0, $first->plannedQtyFor('missing-line'));
        $this->assertCount(2, $plan->trips);
        $this->assertSame([1, 2], $plan->shipments->pluck('seq')->all());
    }

    public function test_four_requests_consolidate_into_one_trip_with_independent_job_status(): void
    {
        $plan = DistributionPlan::factory()->create();
        $trip = Trip::factory()->for($plan, 'plan')->create();

        foreach (range(1, 4) as $seq) {
            $request = DistributionRequest::factory()->withCargo()->create();
            $shipment = Shipment::factory()->for($plan, 'plan')->for($request, 'request')->create();
            TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => $seq]);
        }

        $trip->jobs()->where('seq', 1)->update(['status' => 'delivered']);
        $trip->jobs()->where('seq', 3)->update(['status' => 'failed']);

        $this->assertSame(
            [TripJobStatus::Delivered, TripJobStatus::Pending, TripJobStatus::Failed, TripJobStatus::Pending],
            $trip->fresh()->jobs->pluck('status')->all()
        );
    }

    public function test_a_shipment_appears_once_per_trip(): void
    {
        $shipment = Shipment::factory()->create();
        $trip = Trip::factory()->for($shipment->plan, 'plan')->create();
        $job = ['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id, 'seq' => 1];
        TripJob::create($job);

        $this->expectException(UniqueConstraintViolationException::class);
        TripJob::create(['seq' => 2] + $job);
    }

    public function test_plans_with_executed_work_cannot_be_hard_deleted(): void
    {
        $shipment = Shipment::factory()->create();

        $this->expectException(QueryException::class);
        $shipment->plan->delete();
    }

    public function test_trips_and_shipments_with_jobs_cannot_be_hard_deleted(): void
    {
        $shipment = Shipment::factory()->create();
        $trip = Trip::factory()->for($shipment->plan, 'plan')->create();
        TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id, 'seq' => 1]);

        foreach ([$trip, $shipment, $shipment->request] as $model) {
            try {
                // Savepoint: on PostgreSQL a failed statement aborts the surrounding test transaction.
                DB::transaction(fn () => $model->delete());
                $this->fail(class_basename($model).' with executed work was deleted');
            } catch (QueryException) {
                $this->assertModelExists($model);
            }
        }
    }

    public function test_stop_sequence_is_unique_per_trip(): void
    {
        $trip = Trip::factory()->create();
        $trip->stops()->create(['seq' => 1, 'role' => 'depot', 'label' => 'Gudang Utama']);

        $this->expectException(UniqueConstraintViolationException::class);
        $trip->stops()->create(['seq' => 1, 'role' => 'delivery', 'label' => 'Customer A']);
    }

    public function test_draft_trip_may_have_no_vehicle_or_driver_yet(): void
    {
        $trip = Trip::factory()->create(['vehicle_id' => null, 'driver_id' => null]);

        $this->assertNull($trip->fresh()->vehicle_id);
    }

    public function test_plan_versions_are_append_only(): void
    {
        $version = PlanVersion::create(['plan_id' => DistributionPlan::factory()->create()->id, 'version' => 1, 'snapshot' => []]);

        $this->expectException(LogicException::class);
        $version->update(['snapshot' => ['tampered' => true]]);
    }

    public function test_trip_stops_and_crew_are_removed_with_an_empty_trip(): void
    {
        $trip = Trip::factory()->create();
        $trip->stops()->create(['seq' => 1, 'role' => 'depot', 'label' => 'Gudang Utama']);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']);

        $trip->delete();

        $this->assertSame(0, DB::table('trip_stops')->count());
        $this->assertSame(0, DB::table('trip_crew')->count());
    }

    public function test_crew_member_is_listed_once_per_trip(): void
    {
        $trip = Trip::factory()->create();
        $member = CrewMember::factory()->create();
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => 'driver']);

        $this->expectException(UniqueConstraintViolationException::class);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => 'helper']);
    }

    public function test_database_rejects_unknown_plan_status(): void
    {
        $plan = DistributionPlan::factory()->create();

        $this->expectException(QueryException::class);
        DB::table('distribution_plans')->where('id', $plan->id)->update(['status' => 'approved_by_magic']);
    }

    public function test_plan_versions_are_unique_and_keep_the_snapshot(): void
    {
        $plan = DistributionPlan::factory()->active()->create();
        PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'snapshot' => ['trips' => [['code' => 'TRIP-1']]]]);

        $this->assertSame('TRIP-1', $plan->versions()->first()->snapshot['trips'][0]['code']);
        $this->assertFalse($plan->isEditable());
        $this->assertTrue(DistributionPlan::factory()->create()->isEditable());
        $this->assertSame(PlanStatus::Active, $plan->status);

        $this->expectException(UniqueConstraintViolationException::class);
        PlanVersion::create(['plan_id' => $plan->id, 'version' => 1, 'snapshot' => []]);
    }

    public function test_change_request_records_reason_and_proposal(): void
    {
        $plan = DistributionPlan::factory()->active()->create();
        $change = PlanChangeRequest::create([
            'plan_id' => $plan->id, 'kind' => 'vehicle', 'reason' => 'Truk mogok',
            'proposed_change' => ['trip' => 'TRIP-1', 'vehicle_id' => 'new'],
            'requested_by' => $plan->created_by, 'requested_at' => now(),
        ])->fresh();

        $this->assertSame(PlanChangeStatus::Pending, $change->status);
        $this->assertSame('planner', $change->source->value);
        $this->assertSame('new', $change->proposed_change['vehicle_id']);
        $this->assertTrue($change->plan->is($plan));
    }
}
