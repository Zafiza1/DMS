<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Shift;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-069: the schedule board on PostgreSQL (date columns, uuid filters, crew sub-select, readiness scope). */
#[Group('pgsql')]
class ScheduleBoardPgTest extends PgTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $role): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(User::where('email', "{$role}@dms.local")->firstOrFail());
    }

    public function test_board_entries_clashes_and_filters_on_postgres(): void
    {
        Shift::factory()->create(['code' => 'PG3', 'starts_at' => '22:00:00', 'ends_at' => '06:00:00']);
        $vehicle = Vehicle::factory()->create(['insurance_expires_on' => '2026-12-15']);
        $member = CrewMember::factory()->create();
        $active = DistributionPlan::factory()->create(['status' => 'active']);
        $draft = DistributionPlan::factory()->create(['status' => 'draft']);
        $a = Trip::factory()->create(['plan_id' => $active->id, 'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-14', 'shift' => 'PG3', 'code' => 'TRIP-PG-A']);
        $b = Trip::factory()->create(['plan_id' => $draft->id, 'vehicle_id' => null, 'trip_date' => '2026-12-14', 'shift' => 'PG3', 'code' => 'TRIP-PG-B']);
        TripCrew::create(['trip_id' => $a->id, 'crew_member_id' => $member->id, 'role' => 'driver']);
        TripCrew::create(['trip_id' => $b->id, 'crew_member_id' => $member->id, 'role' => 'driver']);
        VehicleBlock::factory()->create(['vehicle_id' => $vehicle->id, 'starts_at' => '2026-12-19 00:00:00', 'ends_at' => null]);
        CrewLeave::factory()->create(['crew_member_id' => $member->id, 'from_date' => '2026-12-10', 'to_date' => '2026-12-14']);

        $data = $this->as('supervisor')->getJson('/api/v1/schedule-board?from=2026-12-14&to=2026-12-20')->assertOk()->json('data');

        $vehicleRow = collect($data['rows'])->firstWhere('resourceId', $vehicle->id);
        $trip = collect($vehicleRow['entries'])->firstWhere('kind', 'trip');
        $this->assertStringStartsWith('2026-12-14T22:00:00', $trip['from']);
        $this->assertStringStartsWith('2026-12-15T06:00:00', $trip['to'], 'shift 3 crosses midnight');
        // insurance valid through 15 Dec: not ready from 16 Dec, before the open maintenance block from 19 Dec
        $this->assertSame(['not_ready', 'maintenance'], collect($vehicleRow['entries'])->where('kind', 'block')->sortBy('from')->pluck('blockType')->values()->all());

        $crewRow = collect($data['rows'])->firstWhere('resourceId', $member->id);
        $this->assertSame(['TRIP-PG-A', 'TRIP-PG-B'], collect($crewRow['entries'])->where('kind', 'trip')->pluck('tripCode')->sort()->values()->all(), 'trip without a vehicle found through trip_crew');
        $clash = collect($data['clashes'])->firstWhere('resourceId', $member->id);
        $this->assertSame('warning', $clash['severity']);

        $this->as('supervisor')->getJson('/api/v1/schedule-board?from=2026-12-14&to=2026-12-20&depotId=not-a-uuid')->assertStatus(422);
        $ids = $this->as('manager')->getJson('/api/v1/schedule-board?from=2026-12-14&to=2026-12-20&resource=vehicle&readiness=not_ready')
            ->assertOk()->json('data.rows.*.resourceId');
        $this->assertNotContains($vehicle->id, $ids, 'an actively blocked vehicle is blocked, not not_ready');
        $this->as('distadmin')->getJson('/api/v1/schedule-board?from=2026-12-14&to=2026-12-20')->assertOk()
            ->assertDontSee('TRIP-PG-A');
    }
}
