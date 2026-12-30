<?php

namespace Tests\Feature\Field;

use App\Domain\Field\Trips\Services\FieldTripQuery;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\PlanFixtures;
use Tests\TestCase;

/** An approved plan shows up in the field app of its driver, also when the login is connected after the approval. */
class TripReachesDriverTest extends TestCase
{
    use PlanFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-09 08:00:00'));
        $this->seed(DmsSeeder::class);
    }

    private function driverLogin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::DRIVER)->firstOrFail());

        return $user->fresh();
    }

    private function crewOf(Trip $trip): CrewMember
    {
        return CrewMember::findOrFail(TripCrew::where('trip_id', $trip->id)->where('role', 'driver')->sole()->crew_member_id);
    }

    private function link(CrewMember $crew, ?User $user): void
    {
        $this->actingAs($this->seededUser('supervisor@dms.local'))
            ->patchJson("/api/v1/crew/{$crew->id}", ['user_id' => $user?->id])->assertOk();
    }

    /** @return list<string> */
    private function tripsOnPhone(User $user, ?Carbon $since = null): array
    {
        return array_column(app(FieldTripQuery::class)->list($user, $since)['trips'], 'id');
    }

    public function test_approval_sends_the_trip_to_the_driver(): void
    {
        $plan = $this->submittedPlan();
        $trip = Trip::where('plan_id', $plan['id'])->sole();
        $driver = $this->driverLogin();
        $this->crewOf($trip)->update(['user_id' => $driver->id]); // connected without the trip knowing

        $this->assertSame([], $this->tripsOnPhone($driver), 'not before the approval');
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/approve", $this->reviewedToken($plan['id']))->assertOk();

        $this->assertSame([TripStatus::Assigned, $driver->id], [$trip->fresh()->status, $trip->fresh()->driver_id]);
        $this->assertSame([$trip->id], $this->tripsOnPhone($driver));
    }

    public function test_trips_not_departed_follow_the_login_of_the_driver(): void
    {
        $trip = Trip::where('plan_id', $this->activePlanId())->sole();
        $crew = $this->crewOf($trip);
        $departed = Trip::factory()->create(['plan_id' => $trip->plan_id, 'status' => 'in_transit', 'actual_depart_at' => now(), 'driver_id' => null]);
        $departed->crew()->create(['crew_member_id' => $crew->id, 'role' => 'driver']);
        $this->travel(5)->minutes();
        $lastSync = now()->subMinute();

        $first = $this->driverLogin();
        $this->link($crew, $first);
        $this->assertSame($first->id, $trip->fresh()->driver_id);
        $this->assertContains($trip->id, $this->tripsOnPhone($first, $lastSync), 'an incremental sync brings it too');
        $this->assertNull($departed->fresh()->driver_id, 'a departed trip keeps its record');

        $this->link($crew, null);
        $this->assertNull($trip->fresh()->driver_id);
        $this->assertSame([], $this->tripsOnPhone($first));
    }

    public function test_the_migration_repairs_trips_approved_before(): void
    {
        $trip = Trip::where('plan_id', $this->activePlanId())->sole();
        $driver = $this->driverLogin();
        $this->crewOf($trip)->update(['user_id' => $driver->id]);
        $trip->update(['status' => TripStatus::Planned, 'driver_id' => null]);
        $draft = Trip::where('plan_id', $this->draftPlan()['id'])->sole();

        (require database_path('migrations/2026_12_05_420000_042_assign_trips_of_active_plans.php'))->up();

        $this->assertSame([TripStatus::Assigned, $driver->id], [$trip->fresh()->status, $trip->fresh()->driver_id]);
        $this->assertSame(TripStatus::Draft, $draft->fresh()->status);
    }
}
