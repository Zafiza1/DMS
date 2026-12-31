<?php

namespace Tests\Feature;

use App\Domain\Field\Trips\Services\FieldTripQuery;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Constraints\EligibilityRules;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use App\Support\BusinessDay;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\PlanFixtures;
use Tests\TestCase;

/** "Today" is the day in WIB, also between 00:00 and 07:00 WIB when the UTC clock is still on the day before. */
class BusinessDayTest extends TestCase
{
    use PlanFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 01:00:00'));
        $this->seed(DmsSeeder::class);
    }

    private function activeTrip(string $date, ?string $departAt): Trip
    {
        $trip = Trip::where('plan_id', $this->activePlanId())->sole();
        $trip->forceFill(['trip_date' => $date, 'scheduled_depart_at' => $departAt, 'planned_arrival_at' => null, 'planned_return_at' => null])->save();

        return $trip->fresh();
    }

    public function test_the_day_and_its_bounds(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 22:30:00')); // 05:30 WIB on the 15th
        $this->assertSame('2026-12-15', BusinessDay::today()->toDateString());
        $this->assertSame('2026-12-15', BusinessDay::dateOf('2026-12-14 17:00:00'));
        $this->assertSame('2026-12-14 17:00:00', BusinessDay::bound('2026-12-15', false)->toDateTimeString());
        $this->assertSame('2026-12-15 16:59:59', BusinessDay::bound('2026-12-15', true)->toDateTimeString());
        $this->assertSame('expired', DocumentStatus::of(Carbon::parse('2026-12-14'))['status']);
    }

    public function test_monitoring_opens_on_the_wib_day_and_keeps_trips_that_never_left(): void
    {
        $trip = $this->activeTrip('2026-12-15', '2026-12-14 23:00:00'); // departs 06:00 WIB
        $manager = $this->seededUser('manager@dms.local');

        $this->travelTo(Carbon::parse('2026-12-14 22:30:00'));
        $this->actingAs($manager)->getJson('/api/v1/trips')->assertOk()->assertJsonPath('meta.date', '2026-12-15')
            ->assertJsonPath('data.0.code', $trip->code)->assertJsonPath('data.0.attention', null);

        $this->travelTo(Carbon::parse('2026-12-17 03:00:00'));
        $this->getJson('/api/v1/trips')->assertOk()->assertJsonPath('data.0.code', $trip->code)
            ->assertJsonPath('data.0.date', '2026-12-15')->assertJsonPath('data.0.attention', 'late_departure')->assertJsonPath('meta.counts.attention', 1);
        $this->getJson('/api/v1/trips?date=2026-12-16')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_trip_that_did_not_leave_stays_on_the_phone_for_a_week(): void
    {
        $trip = $this->activeTrip('2026-12-15', '2026-12-15 01:00:00');
        $driver = User::factory()->create(['is_active' => true]);
        $driver->roles()->attach(Role::where('code', Role::DRIVER)->firstOrFail());
        CrewMember::whereKey($trip->crew()->where('role', 'driver')->sole()->crew_member_id)->update(['user_id' => $driver->id]);
        $trip->forceFill(['driver_id' => $driver->id])->save();
        $onPhone = fn (): array => array_column(app(FieldTripQuery::class)->list($driver->fresh(), null)['trips'], 'id');

        $this->travelTo(Carbon::parse('2026-12-17 03:00:00'));
        $this->assertSame([$trip->id], $onPhone());
        $this->travelTo(Carbon::parse('2026-12-24 03:00:00'));
        $this->assertSame([], $onPhone());
    }

    public function test_a_trip_leaving_before_seven_can_be_changed(): void
    {
        $trip = $this->activeTrip('2026-12-15', '2026-12-14 22:00:00'); // 05:00 WIB
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$trip->plan_id}/changes", [
            'kind' => 'schedule', 'reason' => 'Pelanggan minta lebih pagi', 'base_version' => $trip->plan->version, 'acknowledge_warnings' => true,
            'trips' => [['trip_id' => $trip->id, 'trip_date' => '2026-12-16', 'scheduled_depart_at' => '2026-12-16T05:00:00+07:00']],
        ])->assertCreated();
    }

    public function test_documents_are_checked_until_the_wib_day_of_the_return(): void
    {
        $trip = $this->activeTrip('2026-12-15', '2026-12-15 01:00:00');
        $trip->forceFill(['planned_return_at' => '2026-12-15 22:00:00'])->save(); // 05:00 WIB on the 16th
        $trip->vehicle->update(['stnk_expires_on' => '2026-12-15']);

        $codes = app(EligibilityRules::class)->check($trip->fresh(['vehicle', 'crew.member']))->pluck('code');
        $this->assertContains('VEHICLE_DOCUMENT_EXPIRED', $codes);
    }

    public function test_reports_count_a_request_on_its_wib_day(): void
    {
        DistributionRequest::query()->update(['created_at' => '2026-11-01 00:00:00']);
        DistributionRequest::factory()->create(['created_at' => '2026-12-14 22:00:00']); // 05:00 WIB on the 15th

        $day = fn (string $date) => $this->actingAs($this->seededUser('manager@dms.local'))
            ->getJson("/api/v1/reports/kpis?from={$date}&to={$date}")->assertOk()->json('data.daily.0.requests');
        $this->assertSame([0, 1], [$day('2026-12-14'), $day('2026-12-15')]);
    }

    public function test_the_open_work_orders_say_what_blocks_the_departure(): void
    {
        $trip = $this->activeTrip('2026-12-15', '2026-12-15 01:00:00');
        $row = $this->actingAs($this->seededUser('supervisor@dms.local'))->getJson('/api/v1/work-orders?open=1')->assertOk()->json('data.0');
        $this->assertSame($trip->id, $row['id']);
        $this->assertContains('CREW_NOT_CHECKED_IN', $row['blockers']);

        $trip->forceFill(['status' => 'in_transit'])->save();
        $this->getJson('/api/v1/work-orders?open=1')->assertOk()->assertJsonCount(0, 'data');
    }
}
