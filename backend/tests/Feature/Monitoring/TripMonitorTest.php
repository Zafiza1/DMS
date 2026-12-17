<?php

namespace Tests\Feature\Monitoring;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /trips: the day's trips with stop/job progress, the last field event and the attention flag. */
class TripMonitorTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->travelTo(CarbonImmutable::parse('2031-05-10 10:00:00'));
    }

    /** @param  array<string, mixed>  $attributes */
    private function trip(array $attributes): Trip
    {
        return Trip::factory()->create($attributes + ['trip_date' => '2031-05-10']);
    }

    private function stop(Trip $trip, int $seq, string $planned, ?string $arrived = null): TripStop
    {
        return TripStop::create([
            'trip_id' => $trip->id, 'seq' => $seq, 'role' => 'delivery', 'label' => 'Stop '.$seq,
            'planned_arrival_at' => $planned, 'arrived_at' => $arrived,
        ]);
    }

    private function job(Trip $trip, string $status): TripJob
    {
        $shipment = Shipment::factory()->create(['plan_id' => $trip->plan_id]);

        return TripJob::create([
            'trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $shipment->distribution_request_id,
            'seq' => TripJob::where('trip_id', $trip->id)->count() + 1, 'status' => $status,
        ]);
    }

    /** @return array<string, mixed> */
    private function monitor(string $date = '2031-05-10'): array
    {
        return $this->actingAs($this->supervisor)->getJson('/api/v1/trips?date='.$date)->assertOk()->json();
    }

    public function test_lists_the_days_trips_with_progress_and_last_event(): void
    {
        $onRoad = $this->trip(['status' => 'in_transit', 'scheduled_depart_at' => '2031-05-10 07:00:00']);
        $this->stop($onRoad, 1, '2031-05-10 08:00:00', '2031-05-10 07:55:00');
        $this->stop($onRoad, 2, '2031-05-10 12:00:00');
        $this->job($onRoad, 'delivered');
        $this->job($onRoad, 'pending');
        FieldEvent::factory()->create(['trip_id' => $onRoad->id, 'type' => 'trip.start', 'client_at' => '2031-05-10 07:01:00']);
        FieldEvent::factory()->create(['trip_id' => $onRoad->id, 'type' => 'stop.arrive', 'client_at' => '2031-05-10 07:55:00']);
        FieldEvent::factory()->rejected()->create(['trip_id' => $onRoad->id, 'type' => 'stop.depart', 'client_at' => '2031-05-10 08:30:00']);

        $this->trip(['status' => 'draft']);
        $this->trip(['status' => 'cancelled']);
        $this->trip(['status' => 'ready', 'trip_date' => '2031-05-11']);

        $body = $this->monitor();

        $this->assertCount(1, $body['data']);
        $row = $body['data'][0];
        $this->assertSame($onRoad->id, $row['id']);
        $this->assertSame('onRoad', $row['phase']);
        $this->assertSame(['total' => 2, 'arrived' => 1], $row['stops']);
        $this->assertSame(['total' => 2, 'done' => 1, 'problem' => 0], $row['jobs']);
        $this->assertSame('Stop 2', $row['nextStop']['label']);
        $this->assertSame('stop.arrive', $row['lastEvent']['type']);
        $this->assertNull($row['attention']);
        $this->assertSame(1, $body['meta']['counts']['onRoad']);
        $this->assertSame('2031-05-10', $body['meta']['date']);
    }

    public function test_flags_late_departure_late_arrival_and_job_problems(): void
    {
        $lateDeparture = $this->trip(['status' => 'ready', 'scheduled_depart_at' => '2031-05-10 09:00:00']);
        $onTimeDeparture = $this->trip(['status' => 'assigned', 'scheduled_depart_at' => '2031-05-10 09:45:00']);
        $lateArrival = $this->trip(['status' => 'in_transit', 'scheduled_depart_at' => '2031-05-10 06:00:00']);
        $this->stop($lateArrival, 1, '2031-05-10 09:00:00');
        $failed = $this->trip(['status' => 'completed', 'scheduled_depart_at' => '2031-05-10 05:00:00']);
        $this->job($failed, 'failed');

        $rows = collect($this->monitor()['data'])->keyBy('id');

        $this->assertSame('late_departure', $rows[$lateDeparture->id]['attention']);
        $this->assertNull($rows[$onTimeDeparture->id]['attention']);
        $this->assertSame('late_arrival', $rows[$lateArrival->id]['attention']);
        $this->assertSame('job_problem', $rows[$failed->id]['attention']);
        $this->assertNull($rows[$failed->id]['nextStop']);
        $this->assertSame(3, $this->monitor()['meta']['counts']['attention']);
    }

    public function test_rejects_a_malformed_date(): void
    {
        $this->actingAs($this->supervisor)->getJson('/api/v1/trips?date=10-05-2031')->assertStatus(422);
    }
}
