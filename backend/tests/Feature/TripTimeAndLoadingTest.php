<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A vehicle or crew member is taken for the planned hours only, and each trip can name its WMS loading point. */
class TripTimeAndLoadingTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private Vehicle $vehicle;

    private CrewMember $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->vehicle = Vehicle::factory()->create();
        $this->driver = CrewMember::factory()->create();
    }

    /** @param  array<string, mixed>  $trip */
    private function savePlan(array $trip): array
    {
        $request = DistributionRequest::factory()->withCargo(10, 'general', 100)->create(['status' => 'validated'])->fresh('items');

        return $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 10]]]],
            'trips' => [$trip + [
                'vehicle_id' => $this->vehicle->id, 'trip_date' => '2026-12-22', 'shift' => 'siang',
                'crew' => [['crew_member_id' => $this->driver->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data');
    }

    /** @return list<string> booking warnings of a second draft plan */
    private function bookingCodes(array $plan): array
    {
        return collect($plan['validation']['violations'])->pluck('code')
            ->filter(fn (string $c) => str_contains($c, 'BOOKED'))->unique()->sort()->values()->all();
    }

    private function hours(string $from, ?string $to, string $date = '2026-12-22'): array
    {
        return ['scheduled_depart_at' => "{$date}T{$from}:00+07:00", 'planned_return_at' => $to === null ? null : "{$date}T{$to}:00+07:00"];
    }

    public function test_the_same_vehicle_and_driver_can_leave_again_after_returning(): void
    {
        $this->savePlan($this->hours('14:00', '15:00'));

        $this->assertSame([], $this->bookingCodes($this->savePlan($this->hours('15:00', '17:00'))));
    }

    public function test_overlapping_hours_clash_even_with_different_shift_labels(): void
    {
        $this->savePlan($this->hours('14:00', '15:30'));

        $this->assertSame(['CREW_TENTATIVELY_BOOKED', 'VEHICLE_TENTATIVELY_BOOKED'],
            $this->bookingCodes($this->savePlan(['shift' => 'sore'] + $this->hours('15:00', '17:00'))));
    }

    public function test_without_a_return_time_the_whole_shift_stays_taken(): void
    {
        $this->savePlan($this->hours('14:00', null));

        $this->assertSame(['CREW_TENTATIVELY_BOOKED', 'VEHICLE_TENTATIVELY_BOOKED'], $this->bookingCodes($this->savePlan($this->hours('15:00', '17:00'))));
    }

    public function test_a_trip_past_midnight_clashes_with_a_trip_of_the_next_day(): void
    {
        $this->savePlan(['scheduled_depart_at' => '2026-12-22T22:00:00+07:00', 'planned_return_at' => '2026-12-23T04:00:00+07:00']);
        $nextDay = ['trip_date' => '2026-12-23'];

        $this->assertNotSame([], $this->bookingCodes($this->savePlan($nextDay + $this->hours('03:00', '06:00', '2026-12-23'))));
        $this->assertCount(2, Trip::all());
    }

    public function test_the_schedule_board_shows_hours_and_no_clash_for_back_to_back_trips(): void
    {
        $this->savePlan($this->hours('14:00', '15:00'));
        $this->savePlan($this->hours('15:00', '17:00'));

        $board = $this->actingAs($this->planner)->getJson('/api/v1/schedule-board?from=2026-12-22&to=2026-12-23&resource=vehicle')->assertOk()->json('data');

        $this->assertSame([], $board['clashes']);
        $entries = collect($board['rows'])->firstWhere('resourceId', $this->vehicle->id)['entries'];
        $this->assertEqualsCanonicalizing(['2026-12-22T07:00:00+00:00', '2026-12-22T08:00:00+00:00'], array_column($entries, 'departAt'));
    }

    public function test_a_trip_stores_its_loading_point(): void
    {
        $warehouse = Location::factory()->create(['type' => 'warehouse']);
        $plan = $this->savePlan(['loading_location_id' => $warehouse->id, 'loading_point' => 'DOCK-03', 'loading_at' => '2026-12-22T13:00:00+07:00'] + $this->hours('14:00', '15:00'));

        $this->assertSame($warehouse->id, $plan['trips'][0]['loadingLocation']['id']);
        $this->assertSame('DOCK-03', $plan['trips'][0]['loadingPoint']);
        $this->assertSame('2026-12-22T06:00:00+00:00', $plan['trips'][0]['loadingAt']);
    }

    public function test_the_loading_place_must_be_a_warehouse_and_loading_comes_before_departure(): void
    {
        $customer = Location::factory()->create(['type' => 'customer']);
        $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [], 'trips' => [['trip_date' => '2026-12-22', 'loading_location_id' => $customer->id, 'loading_at' => '2026-12-22T16:00:00+07:00', 'crew' => [], 'shipment_keys' => [], 'stops' => []] + $this->hours('14:00', '15:00')],
        ])->assertUnprocessable()->assertJsonValidationErrors(['trips.0.loading_location_id', 'trips.0.loading_at'], 'errors');
    }
}
