<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\DeliveryStatus\DeliveryStatusQuery;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Domain\Requests\Models\RequestLocation;
use App\Models\User;
use App\Support\BusinessDay;
use Illuminate\Testing\TestResponse;

/** A request follows its trip to reconciliation; the office confirms what arrived and closes it. */
class RequestDeliveryTest extends FieldEventTestCase
{
    private DistributionRequest $order;

    private RequestItem $item;

    protected function setUp(): void
    {
        parent::setUp();
        $this->order = DistributionRequest::factory()->create([
            'status' => 'planned', 'needed_by' => now()->subDay(), 'cargo_weight_kg' => 100, 'cargo_volume_m3' => 2, 'cargo_area_m2' => 4,
        ]);
        $this->order->items()->delete();
        $this->order->locations()->delete();
        $this->item = RequestItem::create(['distribution_request_id' => $this->order->id, 'line_no' => 1, 'description' => 'Tabung O2', 'qty' => 10, 'uom' => 'tabung', 'weight_kg' => 100, 'cargo_class' => 'general']);
        $location = RequestLocation::create(['distribution_request_id' => $this->order->id, 'seq' => 1, 'role' => 'delivery', 'location_name' => 'Toko A']);
        $this->stop->update(['request_location_id' => $location->id]);
        $this->carry($this->trip, $this->order, $this->item, 10);
    }

    private function carry(Trip $trip, DistributionRequest $request, RequestItem $item, float $qty, int $seq = 1): TripJob
    {
        $shipment = Shipment::create(['code' => 'SHP-'.fake()->unique()->numerify('######'), 'plan_id' => $trip->plan_id, 'distribution_request_id' => $request->id, 'seq' => $seq,
            'planned_qty' => [['request_item_id' => $item->id, 'qty' => $qty]], 'status' => 'pending']);

        return TripJob::create(['trip_id' => $trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => $seq]);
    }

    private function completeStop(string $result, ?float $qty = null): void
    {
        $payload = ['stop_id' => $this->stop->id, 'result' => $result];
        if ($qty !== null) {
            $payload['items'] = [['request_item_id' => $this->item->id, 'actual_qty' => $qty]];
        }
        if (in_array($result, ['partial', 'failed'], true)) {
            $payload['exception_reason'] = 'Toko tutup';
        }
        $this->assertSame('accepted', $this->one($this->ev('stop.complete', $payload))['status']);
    }

    private function requestStatus(): RequestStatus
    {
        return $this->order->fresh()->status;
    }

    private function signIn(string $role): static
    {
        $this->app['auth']->forgetGuards();

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->sync([Role::where('code', $role)->value('id')]);

        return $this->actingAs($user);
    }

    /** @param  array<string, mixed>  $extra */
    private function close(float $qty, array $extra = [], string $role = Role::SUPERVISOR): TestResponse
    {
        return $this->signIn($role)->postJson("/api/v1/requests/{$this->order->id}/close", $extra + [
            'items' => [['request_item_id' => $this->item->id, 'delivered_qty' => $qty]],
        ]);
    }

    public function test_a_request_follows_its_trip_until_the_office_closes_it(): void
    {
        $this->readyToStart();
        $this->assertSame(RequestStatus::Planned, $this->requestStatus());
        $this->close(10)->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');

        $this->assertSame('accepted', $this->one($this->ev('trip.start'))['status']);
        $this->assertSame(RequestStatus::InProgress, $this->requestStatus());

        $this->completeStop('delivered', 10);
        $this->assertSame(RequestStatus::Reconciliation, $this->requestStatus());
        $job = TripJob::query()->sole();
        $this->assertSame('delivered', $job->status->value);
        $this->assertNotNull($job->completed_at);
        $this->signIn(Role::SUPERVISOR)->getJson('/api/v1/requests/summary')->assertOk()->assertJsonPath('data.overdue', 0);

        $summary = $this->getJson("/api/v1/requests/{$this->order->id}/delivery")->assertOk()->json('data');
        $this->assertEquals(10, $summary['items'][0]['reportedQty']);
        $this->assertSame([$this->trip->code, 'delivered'], [$summary['trips'][0]['code'], $summary['trips'][0]['result']]);

        $this->close(10)->assertOk()->assertJsonPath('data.status', 'closed');
        $this->assertSame(1, DistributionRequest::query()->count());
        $this->close(10)->assertStatus(409);
    }

    public function test_goods_that_did_not_arrive_go_on_in_a_follow_up_request(): void
    {
        $this->order->forceFill(['source' => 'erp', 'erp_system' => config('erp.system'), 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-9', 'erp_doc_no_display' => 'SO-9', 'erp_revision' => 1, 'entered_by' => null, 'requester_user_id' => null])->save();
        $this->startTrip();
        $this->completeStop('partial', 6);
        $this->assertSame('Toko tutup', TripJob::query()->sole()->result_note);

        $this->close(6)->assertUnprocessable();
        $this->close(6, ['remaining' => 'replan', 'note' => 'Toko tutup'])->assertUnprocessable();
        $this->close(11)->assertUnprocessable();
        $this->assertSame(RequestStatus::Reconciliation, $this->requestStatus());

        $day = now()->addDays(3)->toDateString();
        $this->close(6, ['remaining' => 'replan', 'needed_by' => $day, 'note' => 'Toko tutup'])->assertOk();
        $this->assertSame(RequestStatus::Closed, $this->requestStatus());

        $next = DistributionRequest::query()->where('follow_up_of_id', $this->order->id)->with(['items', 'locations'])->sole();
        $this->assertSame([RequestStatus::Validated, 'manual', null], [$next->status, $next->source, $next->erp_doc_no]);
        $this->assertSame($day, BusinessDay::dateOf($next->needed_by));
        $this->assertEquals([4, 40], [$next->items->sole()->qty, $next->items->sole()->weight_kg]);
        $this->assertEquals([40, 0.8, 1.6], [$next->cargo_weight_kg, $next->cargo_volume_m3, $next->cargo_area_m2]);
        $this->assertSame('Toko A', $next->locations->sole()->location_name);
        $this->getJson("/api/v1/requests/{$next->id}/delivery")->assertOk()->assertJsonPath('data.followUpOf.code', $this->order->code);
        $this->getJson("/api/v1/requests/{$this->order->id}/delivery")->assertOk()->assertJsonPath('data.followUps.0.code', $next->code);
        $this->getJson('/api/v1/plans/pool')->assertOk()->assertJsonFragment(['code' => $next->code]);

        // The order in the ERP follows the second trip too.
        $second = $this->makeTrip(DistributionPlan::factory()->active()->create(), [$this->driverCrew], ['trip_date' => now()->addDay()->toDateString()]);
        TripStop::create(['trip_id' => $second->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'Toko A', 'request_location_id' => $next->locations->sole()->id]);
        $this->carry($second, $next, $next->items->sole(), 4);
        $order = app(DeliveryStatusQuery::class)->changed(null, [])[$this->order->id];
        $this->assertSame([$this->trip->code, $second->code], array_column($order['deliveries'], 'tripNumber'));
        $this->assertSame(['partially_delivered', 'scheduled'], array_column($order['deliveries'], 'status'));
    }

    public function test_a_failed_delivery_can_be_dropped_with_a_reason(): void
    {
        $this->startTrip();
        $this->completeStop('failed');
        $this->assertSame('failed', TripJob::query()->sole()->status->value);
        $this->close(0, ['remaining' => 'drop'])->assertUnprocessable();
        $this->close(0, ['remaining' => 'drop', 'note' => 'Dibatalkan pelanggan'])->assertOk();
        $this->assertSame(1, DistributionRequest::query()->count());
    }

    public function test_a_request_on_two_trips_waits_for_both_and_a_partial_result_without_numbers_stays_open(): void
    {
        $other = $this->makeTrip($this->plan, [$this->driverCrew]);
        $this->carry($other, $this->order, $this->item, 5, 2);
        $this->startTrip();
        $this->completeStop('partial');
        $this->assertSame(RequestStatus::InProgress, $this->requestStatus());
        $this->signIn(Role::SUPERVISOR)->getJson("/api/v1/requests/{$this->order->id}/delivery")->assertJsonPath('data.items.0.reportedQty', null);

        $this->signIn(Role::MANAGER)->postJson("/api/v1/trips/{$other->id}/cancel", ['note' => 'Tidak jadi berangkat'])->assertOk();
        $this->assertSame(RequestStatus::Reconciliation, $this->requestStatus(), 'the cancelled trip is no longer waited for');
    }

    public function test_a_returned_truck_without_a_result_is_for_the_office_to_check(): void
    {
        $this->startTrip();
        $this->assertSame('accepted', $this->one($this->ev('trip.finish'))['status']);
        $this->assertSame(RequestStatus::Reconciliation, $this->requestStatus());
        $this->assertNull(TripJob::query()->sole()->completed_at);
    }

    public function test_admin_sees_the_delivery_but_cannot_close(): void
    {
        $this->startTrip();
        $this->completeStop('delivered', 10);
        $this->close(10, [], Role::DIST_ADMIN)->assertForbidden();
        $this->getJson("/api/v1/requests/{$this->order->id}/delivery")->assertOk();
    }
}
