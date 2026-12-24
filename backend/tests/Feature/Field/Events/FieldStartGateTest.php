<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Models\DistributionRequest;

/** T-074 (AD-03, SOD-11): the start gate runs under the trip lock; only the driver starts or finishes. */
class FieldStartGateTest extends FieldEventTestCase
{
    public function test_helper_cannot_start(): void
    {
        $this->readyToStart();
        $result = $this->one($this->ev('trip.start'), $this->helperToken);
        $this->assertSame(['rejected', 'ONLY_DRIVER_CAN_START'], [$result['status'], $result['code']]);
        $this->assertNull($this->trip->fresh()->actual_depart_at);
    }

    public function test_helper_cannot_finish(): void
    {
        $this->startTrip();
        $result = $this->one($this->ev('trip.finish'), $this->helperToken);
        $this->assertSame(['rejected', 'ONLY_DRIVER_CAN_START'], [$result['status'], $result['code']]);
        $this->assertNull($this->trip->fresh()->actual_return_at);
    }

    public function test_gate_reasons_come_back_as_codes(): void
    {
        $this->assertSame('CHECKLIST_INCOMPLETE', $this->one($this->ev('trip.start'))['code']);
        $this->one($this->ev('checklist.submit', ['items' => $this->answers()]));
        $this->assertSame('CREW_NOT_CHECKED_IN', $this->one($this->ev('trip.start'))['code']);
        $this->assertNull($this->trip->fresh()->actual_depart_at);
    }

    public function test_downtime_and_loading_check_block_the_start(): void
    {
        $this->readyToStart();
        $block = VehicleBlock::query()->forceCreate([
            'vehicle_id' => $this->trip->vehicle_id, 'block_type' => 'downtime', 'starts_at' => now()->subHour(), 'ends_at' => null,
            'reason' => 'Mesin', 'created_by' => $this->driver->id, 'origin' => 'manual',
        ]);
        $this->assertSame('VEHICLE_DOWNTIME', $this->one($this->ev('trip.start'))['code']);
        $block->forceFill(['ends_at' => now()->subMinute()])->save();

        $request = DistributionRequest::factory()->withCargo(10, 'pressurized_gas', 100)->create(['status' => 'validated'])->fresh('items');
        $shipment = Shipment::factory()->create(['plan_id' => $this->plan->id, 'distribution_request_id' => $request->id,
            'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => 10]]]);
        TripJob::create(['trip_id' => $this->trip->id, 'shipment_id' => $shipment->id, 'distribution_request_id' => $request->id, 'seq' => 1, 'status' => 'pending']);
        $this->assertSame('LOADING_CHECK_MISSING', $this->one($this->ev('trip.start'))['code']);

        // Goods from a warehouse must be loaded first.
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->assertSame('LOADING_INCOMPLETE', $this->one($this->ev('trip.start'))['code']);
    }

    public function test_double_start_only_one_departs(): void
    {
        $this->readyToStart();
        $results = $this->batch([$this->ev('trip.start'), $this->ev('trip.start')])->json('results');
        $this->assertSame('accepted', $results[0]['status']);
        $this->assertSame(['rejected', 'TRIP_ALREADY_STARTED'], [$results[1]['status'], $results[1]['code']]);
        $this->assertSame('in_transit', $this->trip->fresh()->status->value);
    }
}
