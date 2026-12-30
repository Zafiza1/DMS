<?php

namespace Tests\Feature\Fleet;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Models\TripCheckIn;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** Dummy drivers and crew go, people of the ERP and trip history stay (owner request 2026-12-30). */
class RemoveManualCrewTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    #[Group('pg-owner')] // dms_app may not delete people; the job runs as the table owner
    public function test_only_crew_that_is_not_from_the_erp_goes(): void
    {
        $this->seed(DmsSeeder::class);
        $trip = $this->activeScenario('general')['trip'];
        $busy = TripCrew::query()->where('trip_id', $trip->id)->firstOrFail()->crew_member_id;
        $person = function (?int $erpId, bool $crew = true): Employee {
            $employee = Employee::factory()->create();
            $employee->forceFill(['erp_employee_id' => $erpId])->save();
            if ($crew) {
                CrewMember::factory()->create(['employee_id' => $employee->id, 'name' => $employee->name]);
            }

            return $employee;
        };
        [$dummy, $erp, $staff] = [$person(null), $person(77), $person(null, false)];
        $loose = CrewMember::factory()->create(['employee_id' => null]);

        $this->artisan('dms:remove-manual-crew')->expectsOutputToContain('Nothing changed')->assertSuccessful();
        $this->assertModelExists($dummy);

        $confirm = ['--confirm' => basename((string) DB::connection()->getDatabaseName())];
        $this->artisan('dms:remove-manual-crew', $confirm)->expectsOutputToContain('on an open trip')->assertSuccessful();
        $this->assertModelMissing($dummy);
        $this->assertModelMissing($loose);
        $this->assertModelExists($erp);
        $this->assertModelExists($staff);
        $this->assertTrue(CrewMember::query()->where('employee_id', $erp->id)->exists());
        $this->assertTrue(CrewMember::query()->findOrFail($busy)->is_active);

        $trip->forceFill(['status' => 'closed'])->save();
        $this->artisan('dms:remove-manual-crew', $confirm)->assertSuccessful();
        $this->assertFalse(CrewMember::query()->findOrFail($busy)->is_active);
    }

    #[Group('pg-owner')]
    public function test_from_trips_takes_them_off_and_keeps_the_trip(): void
    {
        $this->seed(DmsSeeder::class);
        $trip = $this->activeScenario('general')['trip'];
        $crew = TripCrew::query()->where('trip_id', $trip->id)->pluck('crew_member_id');
        $seen = $crew->first();
        $confirm = ['--from-trips' => true, '--confirm' => basename((string) DB::connection()->getDatabaseName())];

        $this->artisan('dms:remove-manual-crew', ['--from-trips' => true])->expectsOutputToContain($trip->code)->assertSuccessful();
        $this->assertSame($crew->count(), TripCrew::query()->where('trip_id', $trip->id)->count());

        TripCheckIn::query()->where('trip_id', $trip->id)->delete();
        TripCheckIn::query()->forceCreate(['trip_id' => $trip->id, 'crew_member_id' => $seen, 'recorded_by' => $this->seededUser('distadmin@dms.local')->id, 'on_behalf' => true, 'received_at' => now()]);
        $other = CrewMember::factory()->create();
        TripCrew::query()->create(['trip_id' => $trip->id, 'crew_member_id' => $other->id, 'role' => 'helper']);

        $this->artisan('dms:remove-manual-crew', $confirm)->assertSuccessful();
        $this->assertModelMissing($other);
        $this->assertModelExists($trip);
        $this->assertFalse(CrewMember::query()->findOrFail($seen)->is_active);
        $this->assertSame([$seen], TripCrew::query()->where('trip_id', $trip->id)->pluck('crew_member_id')->all());
    }

    public function test_the_employee_list_offers_and_applies_the_erp_filters(): void
    {
        $this->seed(DmsSeeder::class);
        Employee::factory()->create(['name' => 'Ani', 'site_code' => 'S1']);
        Employee::factory()->create(['name' => 'Budi', 'site_code' => 'S2']);

        $this->actingAs($this->seededUser('superadmin@dms.local'))->getJson('/api/v1/employees?site=S1')->assertOk()
            ->assertJsonPath('data.0.name', 'Ani')->assertJsonCount(1, 'data')
            ->assertJsonPath('filters.sites', [['code' => 'S1', 'name' => 'S1'], ['code' => 'S2', 'name' => 'S2']]);
    }
}
