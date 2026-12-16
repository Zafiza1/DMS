<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Jobs\RecheckTripReadiness;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/** T-066: the re-check's upsert and resolve against the real partial unique index `uq_trw_open` (T-040). */
#[Group('pgsql')]
class ReadinessRecheckPgTest extends PgTestCase
{
    use DatabaseTransactions;

    public function test_job_raises_once_resolves_when_fixed_and_reopens_on_postgres(): void
    {
        $this->travelTo('2026-12-15 01:00:00');
        $vehicle = Vehicle::factory()->create(['kir_expires_on' => '2026-12-18']);
        $driver = CrewMember::factory()->create(['license_class' => 'B2', 'license_expires_on' => '2027-12-31']);
        $trip = Trip::factory()->for(DistributionPlan::factory()->create(['status' => 'active']), 'plan')->create([
            'vehicle_id' => $vehicle->id, 'trip_date' => '2026-12-20', 'status' => 'planned', 'scheduled_depart_at' => '2026-12-20 07:00:00',
        ]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);
        $run = fn () => app()->call([new RecheckTripReadiness, 'handle']);

        $this->assertSame(1, $run()['raised']);
        $this->assertSame(0, $run()['raised']);
        $this->assertSame(1, TripReadinessWarning::where('trip_id', $trip->id)->whereNull('resolved_at')->count());

        $vehicle->update(['kir_expires_on' => '2027-12-18']);
        $this->assertSame(1, $run()['resolved']);

        $vehicle->update(['kir_expires_on' => '2026-12-18']);
        $this->assertSame(1, $run()['raised']); // the partial unique index allows a new open row after a resolved one
        $this->assertSame(2, TripReadinessWarning::where('trip_id', $trip->id)->count());
    }
}
