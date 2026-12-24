<?php

namespace Tests\Feature\Pg;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;
use Tests\Support\ReadinessFixtures;
use Tests\Support\ReadinessScenario;

/** `dms:reset-operational-data` as the table owner: an approved plan with check-ins passes the delete guards of migration 021. */
#[Group('pgsql')]
#[Group('pg-owner')]
class ResetOperationalDataPgTest extends PgTestCase
{
    use DatabaseTransactions, ReadinessFixtures, ReadinessScenario;

    public function test_it_deletes_an_approved_plan_with_its_protected_rows(): void
    {
        // The guards compare with the start of the (test) transaction: build in the past, reset a little later.
        $this->travelTo(now()->subHour());
        $this->seed(DmsSeeder::class);
        $s = $this->activeScenario();
        $this->checkInAll($s);
        $this->assertGreaterThan(0, DB::table('plan_versions')->count());
        $this->travel(30)->minutes();

        $this->artisan('dms:reset-operational-data', ['--confirm' => DB::connection()->getDatabaseName()])->assertSuccessful();

        $this->assertSame([0, 0, 0, 0], [DistributionPlan::count(), Trip::count(), DB::table('plan_versions')->count(), DB::table('trip_check_ins')->count()]);
        $this->assertSame([6, 10], [Vehicle::count(), DistributionRequest::count()]);
    }
}
