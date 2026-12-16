<?php

namespace Tests\Feature\Readiness;

use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Jobs\RecheckTripReadiness;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-066 (FR-025b, UF-19): daily re-check of approved future plans. */
class ReadinessRecheckJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->travelTo('2026-12-15 01:00:00');
    }

    private function trip(array $vehicle = [], array $planAttrs = ['status' => 'active'], array $tripAttrs = []): Trip
    {
        $driver = CrewMember::factory()->create(['license_class' => 'B2', 'license_expires_on' => '2027-12-31']);
        $trip = Trip::factory()->for(DistributionPlan::factory()->create($planAttrs), 'plan')->create($tripAttrs + [
            'vehicle_id' => Vehicle::factory()->create($vehicle)->id,
            'trip_date' => '2026-12-20', 'status' => 'planned', 'scheduled_depart_at' => '2026-12-20 07:00:00',
        ]);
        TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $driver->id, 'role' => 'driver']);

        return $trip;
    }

    private function run_(): array
    {
        return app()->call([new RecheckTripReadiness, 'handle']);
    }

    private function managerNotifications(): int
    {
        // notifications.data is a text column on PostgreSQL (no JSON operators): filter the decoded attribute in PHP.
        return User::where('email', 'manager@dms.local')->firstOrFail()->notifications()->get()
            ->filter(fn ($n) => ($n->data['event'] ?? null) === RecheckTripReadiness::NOTIFICATION_EVENT)->count();
    }

    public function test_writes_warning_once(): void
    {
        $trip = $this->trip(['kir_expires_on' => '2026-12-18']);

        $first = $this->run_();
        $second = $this->run_();

        $this->assertSame(1, $first['raised']);
        $this->assertSame(0, $second['raised']);
        $warnings = TripReadinessWarning::where('trip_id', $trip->id)->get();
        $this->assertCount(1, $warnings);
        $this->assertSame('VEHICLE_DOCUMENT_EXPIRED', $warnings[0]->code);
        $this->assertSame('kir', $warnings[0]->document);
        $this->assertSame('2026-12-18', $warnings[0]->expires_on->toDateString());
        $this->assertNull($warnings[0]->resolved_at);
        $this->assertSame(1, $this->managerNotifications()); // the second run adds nothing
    }

    public function test_clears_when_fixed(): void
    {
        $trip = $this->trip(['kir_expires_on' => '2026-12-18']);
        $this->run_();

        $trip->vehicle->update(['kir_expires_on' => '2027-12-18']); // renewed
        $result = $this->run_();

        $this->assertSame(1, $result['resolved']);
        $this->assertSame(0, TripReadinessWarning::where('trip_id', $trip->id)->whereNull('resolved_at')->count());

        $trip->vehicle->update(['kir_expires_on' => '2026-12-18']); // lapses again: a new open row, history kept
        $this->run_();
        $this->assertSame(2, TripReadinessWarning::where('trip_id', $trip->id)->count());
    }

    public function test_notifies_manager(): void
    {
        $trip = $this->trip();
        CrewLeave::factory()->create(['crew_member_id' => $trip->crew->first()->crew_member_id, 'from_date' => '2026-12-19', 'to_date' => '2026-12-21']);

        $this->run_();

        $note = User::where('email', 'manager@dms.local')->firstOrFail()->notifications()->first();
        $this->assertSame(RecheckTripReadiness::NOTIFICATION_EVENT, $note->data['event']);
        $this->assertSame(1, $note->data['count']);
        $this->assertSame('CREW_ON_LEAVE', $note->data['warnings'][0]['code']);
        $this->assertSame($trip->code, $note->data['warnings'][0]['trip_code']);
        $this->assertSame(0, User::where('email', 'supervisor@dms.local')->firstOrFail()->notifications()->count());
    }

    public function test_only_approved_future_not_started_trips_are_rechecked(): void
    {
        $this->trip(['kir_expires_on' => '2026-12-01'], ['status' => 'draft']);
        $this->trip(['kir_expires_on' => '2026-12-01'], ['status' => 'pending_approval']);
        $this->trip(['kir_expires_on' => '2026-12-01'], ['status' => 'active'], ['trip_date' => '2026-12-14']);
        $this->trip(['kir_expires_on' => '2026-12-01'], ['status' => 'active'], ['status' => 'in_transit']);

        $this->assertSame(['raised' => 0, 'resolved' => 0, 'trips' => 0], $this->run_());
        $this->assertSame(0, $this->managerNotifications());
    }

    public function test_warning_of_a_trip_that_left_scope_is_resolved(): void
    {
        $trip = $this->trip(['kir_expires_on' => '2026-12-18']);
        $this->run_();

        $trip->update(['status' => 'cancelled']);
        $this->run_();

        $this->assertSame(0, TripReadinessWarning::whereNull('resolved_at')->count());
    }

    public function test_job_is_scheduled_daily(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('dms:recheck-readiness')->assertExitCode(0);
    }
}
