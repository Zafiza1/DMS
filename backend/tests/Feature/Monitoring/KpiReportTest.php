<?php

namespace Tests\Feature\Monitoring;

use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /reports/kpis: intake counts, job results, OTD/OTP, utilisation and the daily series for a period. */
class KpiReportTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->travelTo(CarbonImmutable::parse('2031-06-30 12:00:00'));
    }

    /** @return array<string, mixed> */
    private function kpis(string $query): array
    {
        return $this->actingAs($this->manager)->getJson('/api/v1/reports/kpis?'.$query)->assertOk()->json('data');
    }

    private function job(Trip $trip, string $status, ?string $completedAt = null): void
    {
        $shipment = Shipment::factory()->create(['plan_id' => $trip->plan_id]);
        TripJob::create([
            'trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id,
            'seq' => TripJob::where('trip_id', $trip->id)->count() + 1, 'status' => $status, 'completed_at' => $completedAt,
        ]);
    }

    private function stop(Trip $trip, int $seq, string $role, string $planned, string $arrived): void
    {
        TripStop::create(['trip_id' => $trip->id, 'seq' => $seq, 'role' => $role, 'label' => 'S'.$seq, 'planned_arrival_at' => $planned, 'arrived_at' => $arrived]);
    }

    public function test_computes_period_kpis(): void
    {
        $before = $this->kpis('from=2031-06-01&to=2031-06-10');

        DistributionRequest::factory()->withCargo(10, 'general', 50)->create(['status' => 'in_review', 'priority' => 'urgent', 'created_at' => '2031-06-02 09:00:00']);
        DistributionRequest::factory()->withCargo(10, 'general', 50)->create(['status' => 'validated', 'priority' => 'normal', 'created_at' => '2031-06-03 09:00:00']);
        DistributionRequest::factory()->withCargo(10, 'general', 50)->create(['status' => 'validated', 'created_at' => '2031-07-01 09:00:00']);

        $trip = Trip::factory()->create(['status' => 'completed', 'trip_date' => '2031-06-05']);
        $this->job($trip, 'delivered', '2031-06-05 10:00:00');
        $this->job($trip, 'picked_up', '2031-06-05 11:00:00');
        $this->job($trip, 'failed');
        $this->job($trip, 'pending');
        $this->stop($trip, 1, 'delivery', '2031-06-05 10:00:00', '2031-06-05 09:50:00');
        $this->stop($trip, 2, 'delivery', '2031-06-05 11:00:00', '2031-06-05 11:20:00');
        $this->stop($trip, 3, 'pickup', '2031-06-05 12:00:00', '2031-06-05 12:00:00');
        Trip::factory()->create(['status' => 'cancelled', 'trip_date' => '2031-06-05']);
        // Last day of the period, set as a Carbon value (stored with a time part): still inside the range.
        Trip::factory()->create(['status' => 'ready', 'trip_date' => CarbonImmutable::parse('2031-06-10 00:00:00')]);

        $after = $this->kpis('from=2031-06-01&to=2031-06-10');

        $this->assertSame(['from' => '2031-06-01', 'to' => '2031-06-10', 'days' => 10], $after['period']);
        $this->assertSame($before['requests']['total'] + 2, $after['requests']['total']);
        $this->assertSame($before['requests']['byPriority']['urgent'] + 1, $after['requests']['byPriority']['urgent']);
        $this->assertSame(2, $after['trips']['total']);
        $this->assertSame(4, $after['jobs']['total']);
        $this->assertSame(2, $after['jobs']['done']);
        $this->assertSame(1, $after['jobs']['problem']);
        $this->assertEqualsWithDelta(66.7, $after['jobs']['successRate'], 0.01);
        $this->assertSame(['measured' => 2, 'onTime' => 1, 'rate' => 50], $after['onTimeDelivery']);
        $this->assertSame(['measured' => 1, 'onTime' => 1, 'rate' => 100], $after['onTimePickup']);
        $this->assertSame(2, $after['utilisation']['vehicleDaysUsed']);
        $this->assertCount(10, $after['daily']);
        $day5 = collect($after['daily'])->firstWhere('date', '2031-06-05');
        $this->assertSame(['date' => '2031-06-05', 'requests' => 0, 'trips' => 1, 'jobsDone' => 2], $day5);
    }

    public function test_defaults_to_the_last_30_days_and_bounds_the_range(): void
    {
        $data = $this->kpis('');
        $this->assertSame(['from' => '2031-06-01', 'to' => '2031-06-30', 'days' => 30], $data['period']);
        $this->assertNull($data['onTimeDelivery']['rate']);

        $this->actingAs($this->manager)->getJson('/api/v1/reports/kpis?from=2030-01-01&to=2031-06-30')->assertStatus(422);
        $this->actingAs($this->manager)->getJson('/api/v1/reports/kpis?from=2031-06-10&to=2031-06-01')->assertStatus(422);
    }
}
