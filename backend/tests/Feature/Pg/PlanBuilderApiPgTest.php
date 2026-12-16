<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-068: the pool, list filters and cylinder moves run on PostgreSQL (uuid filters, ESCAPE LIKE, NULL ordering, row locks). */
#[Group('pgsql')]
class PlanBuilderApiPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    public function test_pool_filters_list_filters_and_moves(): void
    {
        $location = Location::factory()->create(['region' => 'Jawa Barat']);
        $with = DistributionRequest::factory()->withCargo(10, 'pressurized_gas', 500)->create(['status' => 'validated', 'needed_by' => '2026-12-20 10:00:00', 'business_ref_no' => '50%_ref'])->fresh(['items']);
        $with->locations()->first()->update(['location_id' => $location->id]);
        DistributionRequest::factory()->withCargo(3, 'general', 30)->create(['status' => 'validated'])->fresh(['items']); // no deadline: NULL ordering

        $pool = fn (array $q) => $this->actingAs($this->planner)->getJson('/api/v1/plans/pool?'.http_build_query($q));
        $pool([])->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.code', $with->code); // dated before undated
        $pool(['region' => 'jawa barat', 'cargoClass' => 'pressurized_gas', 'locationId' => $location->id, 'department' => 'SALES', 'type' => 'DLV', 'q' => '50%_'])
            ->assertOk()->assertJsonPath('meta.shown', 1);
        $pool(['q' => '__'])->assertOk()->assertJsonPath('meta.shown', 0); // LIKE wildcards are literal

        $trip = fn (array $keys) => [
            'vehicle_id' => Vehicle::factory()->gasCertified()->create(['capacity_weight_kg' => 6000])->id,
            'trip_date' => '2026-12-10', 'shift' => 'pagi', 'scheduled_depart_at' => '2026-12-10 07:00:00',
            'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
            'shipment_keys' => $keys, 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
        ];
        $created = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $with->id, 'planned_qty' => [['request_item_id' => $with->items->first()->id, 'qty' => 10]]]],
            'trips' => [$trip(['s1']), $trip([])],
        ])->assertCreated();
        $id = $created->json('data.id');
        [$a, $b] = collect($created->json('data.trips'))->pluck('key')->sort()->values()->all();

        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/allocations", [
            'expected_updated_at' => $created->json('data.updatedAt') ?? DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            'moves' => [['request_item_id' => $with->items->first()->id, 'from_trip_key' => $a, 'to_trip_key' => $b, 'qty' => 4]],
        ])->assertOk()->assertJsonPath('data.validation.errors', 0);

        // Refusal path on PostgreSQL: row locks, savepoint-free rollback and the engine finding in the 422.
        $item = $with->items->first()->id;
        $this->actingAs($this->planner)->postJson("/api/v1/plans/{$id}/allocations", [
            'expected_updated_at' => DistributionPlan::findOrFail($id)->updated_at->toIso8601String(),
            'moves' => [['request_item_id' => $item, 'from_trip_key' => $b, 'to_trip_key' => $a, 'qty' => 99]],
        ])->assertStatus(422)->assertJsonPath('error.code', 'CYLINDER_MOVE_TOO_MANY');

        $list = fn (array $q) => $this->actingAs($this->planner)->getJson('/api/v1/plans?'.http_build_query($q))->assertOk();
        $list(['status' => 'draft,active', 'dateFrom' => '2026-12-01', 'dateTo' => '2026-12-31', 'q' => '50%_', 'builderId' => $this->planner->id])->assertJsonCount(1, 'data');
        $list(['vehicleId' => Trip::where('plan_id', $id)->value('vehicle_id')])->assertJsonCount(1, 'data');
        $list(['driverId' => TripCrew::query()->value('crew_member_id')])->assertJsonCount(1, 'data');
    }
}
