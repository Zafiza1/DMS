<?php

namespace Tests\Feature\Erp;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpDeliveryUpdate;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\TripCargo;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** The delivery steps of a sales order, reported to `POST /delivery-updates` of the ERP. */
class DeliveryReporterTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    private Trip $trip;

    /** @var list<Request> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        config(['erp.driver' => 'http', 'erp.allowed_hosts' => ['erp.example.test']]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        (new ErpConnection)->forceFill([
            'system' => config('erp.system'), 'base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'is_active' => true, 'interval_minutes' => 60, 'secret' => 'test-key-123',
        ])->save();
        $this->trip = $this->activeScenario('general')['trip'];
        DistributionRequest::query()->findOrFail($this->trip->jobs()->firstOrFail()->distribution_request_id)->forceFill([
            'source' => 'erp', 'entered_by' => null, 'requester_user_id' => null, 'erp_system' => config('erp.system'), 'erp_doc_type' => 'SO',
            'erp_doc_no' => 'SO/1', 'erp_doc_no_display' => 'SO/1', 'erp_revision' => 1,
        ])->save();
        $this->answer(201);
    }

    private function answer(int $status): void
    {
        Http::swap(new Factory);
        Http::fake(function (Request $r) use ($status) {
            $this->sent[] = $r;

            return Http::response(['data' => []], $status);
        });
    }

    /** @return list<string> the statuses this run sent */
    private function report(): array
    {
        $this->sent = [];
        $this->artisan('dms:erp-delivery-updates')->assertSuccessful();

        return array_map(fn (Request $r) => $r['status'], $this->sent);
    }

    private function finish(string $result): void
    {
        $stop = $this->trip->stops()->where('role', 'delivery')->firstOrFail();
        FieldEvent::query()->forceCreate([
            'user_id' => User::query()->firstOrFail()->id, 'client_event_id' => fake()->uuid(), 'trip_id' => $this->trip->id, 'stop_id' => $stop->id, 'on_behalf' => false,
            'type' => 'stop.complete', 'plan_version' => 1, 'payload' => ['stop_id' => $stop->id, 'result' => $result], 'payload_hash' => str_repeat('a', 64),
            'status' => FieldEvent::STATUS_ACCEPTED, 'client_at' => now(), 'received_at' => now(), 'clock_skew_ms' => 0, 'late_after_token_expiry' => false,
        ]);
    }

    public function test_each_step_is_reported_once_with_driver_and_vehicle(): void
    {
        $this->assertSame(['ASSIGNED'], $this->report());
        $first = $this->sent[0];
        $this->assertSame(['POST', 'https://erp.example.test/api/v1/delivery-updates'], [$first->method(), $first->url()]);
        $this->assertSame(['SO/1', $this->trip->code, 'Dijadwalkan', $this->trip->vehicle->plate_no, $this->trip->driver->name], [$first['order_number'], $first['delivery_number'], $first['status_label'], $first['vehicle'], $first['driver']]);
        $this->assertNotEmpty($first->header('Idempotency-Key')[0]);
        $this->assertSame([], $this->report(), 'nothing new');

        // Departure and arrival fall between two runs: both are told, in order.
        $this->trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()->subMinutes(30)])->save();
        $this->trip->stops()->where('role', 'delivery')->firstOrFail()->forceFill(['arrived_at' => now()])->save();
        $this->assertSame(['ON_THE_WAY', 'ARRIVED'], $this->report());
        $this->finish('delivered');
        $this->assertSame(['DELIVERED'], $this->report());
        $this->assertSame([], $this->report());
        $this->assertSame(4, ErpDeliveryUpdate::query()->where('state', 'sent')->count());
    }

    private function load(int $qty): void
    {
        $item = $this->trip->jobs()->firstOrFail()->shipment->planned_qty[0]['request_item_id'];
        $this->actingAs($this->seededUser('distadmin@dms.local'))
            ->putJson("/api/v1/readiness/trips/{$this->trip->id}/loading", ['lines' => [['request_item_id' => $item, 'available_qty' => 100, 'loaded_qty' => $qty]]])->assertOk();
    }

    public function test_the_goods_are_told_as_picked_up_when_everything_is_loaded(): void
    {
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->assertSame(['ASSIGNED'], $this->report());
        $this->load(60);
        $this->assertSame([], $this->report(), 'only a part is loaded');
        $this->load(100);
        $this->assertSame(['PICKED_UP'], $this->report());
        $this->assertSame('Barang diambil', $this->sent[0]['status_label']);
        $this->load(60);
        $this->assertSame([], $this->report(), 'a corrected figure takes nothing back');

        $this->trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->assertSame(['ON_THE_WAY'], $this->report());
    }

    public function test_loading_and_departure_between_two_runs_are_both_told(): void
    {
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->report();
        $this->load(100);
        $this->trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->assertSame(['PICKED_UP', 'ON_THE_WAY'], $this->report());
    }

    public function test_cargo_that_needs_a_loading_check_is_picked_up_after_it_passed(): void
    {
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->mock(TripCargo::class, fn ($m) => $m->makePartial()->shouldReceive('requiresLoadingCheck')->andReturn(true));
        $this->load(100);
        $this->assertSame(['ASSIGNED'], $this->report());
        $check = new TripLoadingCheck(['trip_id' => $this->trip->id, 'result' => 'not_ok']);
        $check->forceFill(['plan_id' => $this->trip->plan_id, 'checked_by' => $this->seededUser('distadmin@dms.local')->id, 'checked_at' => now()])->save();
        $this->assertSame([], $this->report());
        $check->update(['result' => 'ok']);
        $this->assertSame(['PICKED_UP'], $this->report());
    }

    public function test_a_failed_delivery_and_a_truck_back_without_a_result_are_told(): void
    {
        $this->trip->forceFill(['status' => 'returned', 'actual_depart_at' => now()->subHour(), 'actual_return_at' => now()])->save();
        $this->assertSame(['ON_THE_WAY', 'ON_THE_WAY'], $this->report());
        $this->assertSame('Truk kembali, hasil belum dicatat', $this->sent[1]['status_label']);
        $this->finish('failed');
        $this->assertSame(['FAILED'], $this->report());
    }

    public function test_a_cancelled_trip_is_told_unless_it_was_already_finished(): void
    {
        $this->report();
        $this->trip->forceFill(['status' => 'cancelled'])->save();
        $this->assertSame(['CANCELLED'], $this->report());
        $this->assertSame([], $this->report());
    }

    public function test_a_plan_that_is_not_active_for_a_moment_is_no_cancellation(): void
    {
        $this->report();
        $this->trip->plan->forceFill(['status' => 'pending_approval'])->save();
        $this->assertSame([], $this->report());
    }

    public function test_an_unreachable_erp_gets_the_same_request_again_later(): void
    {
        $this->answer(500);
        $this->assertSame(['ASSIGNED'], $this->report());
        $key = $this->sent[0]->header('Idempotency-Key');
        $status = $this->actingAs($this->seededUser('superadmin@dms.local'))->getJson('/api/v1/integrations/erp/status')->assertOk()->json('data.deliveryUpdates');
        $this->assertSame([true, 1, 0], [$status['enabled'], $status['pending'], $status['refused']]);
        $this->assertStringContainsString('/delivery-updates: HTTP 500', $status['error']);

        $this->answer(201);
        $this->travel(2)->minutes();
        $this->assertSame(['ASSIGNED'], $this->report());
        $this->assertSame($key, $this->sent[0]->header('Idempotency-Key'));
        $this->assertSame([], $this->report());
    }

    public function test_a_step_the_erp_refuses_is_given_up_after_a_while_and_holds_later_steps_until_then(): void
    {
        $this->answer(422);
        $this->assertSame(['ASSIGNED'], $this->report());
        $this->trip->forceFill(['status' => 'in_transit', 'actual_depart_at' => now()])->save();
        $this->assertSame([], $this->report(), 'waits, and the departure does not overtake it');
        for ($i = 0; $i < 7; $i++) {
            $this->travel(1)->hours();
            $this->report();
        }
        $this->assertSame('refused', ErpDeliveryUpdate::query()->where('status', 'ASSIGNED')->sole()->state);
        $this->answer(201);
        $this->travel(1)->hours();
        $this->assertSame(['ON_THE_WAY'], $this->report());
    }

    public function test_it_sends_nothing_when_switched_off_or_not_connected(): void
    {
        config(['erp.delivery_updates' => false]);
        $this->assertSame([], $this->report());
        config(['erp.delivery_updates' => true]);
        ErpConnection::query()->update(['is_active' => false]);
        $this->assertSame([], $this->report());
        $this->assertSame(0, ErpDeliveryUpdate::count());
    }
}
