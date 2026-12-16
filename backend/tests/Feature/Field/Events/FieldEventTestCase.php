<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Field\Auth\FieldAuthTestCase;

/** T-074 helpers: an active plan with one assigned trip (driver, login helper, external helper, two stops) and event builders. */
abstract class FieldEventTestCase extends FieldAuthTestCase
{
    protected User $driver;

    protected User $helper;

    protected CrewMember $driverCrew;

    protected CrewMember $helperCrew;

    protected CrewMember $externalCrew;

    protected DistributionPlan $plan;

    protected Trip $trip;

    protected TripStop $depot;

    protected TripStop $stop;

    protected string $driverToken;

    protected string $helperToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = $this->driver(Role::DRIVER, 'budi.driver@example.test');
        $this->helper = $this->driver(Role::HELPER, 'eko.helper@example.test');
        $this->driverCrew = CrewMember::where('user_id', $this->driver->id)->firstOrFail();
        $this->helperCrew = CrewMember::where('user_id', $this->helper->id)->firstOrFail();
        $this->helperCrew->forceFill(['role' => 'helper'])->save();
        $this->externalCrew = CrewMember::factory()->helper()->create(['user_id' => null, 'is_active' => true]);
        $this->plan = DistributionPlan::factory()->active()->create();
        $this->trip = $this->makeTrip($this->plan, [$this->driverCrew, $this->helperCrew, $this->externalCrew]);
        $this->depot = TripStop::create(['trip_id' => $this->trip->id, 'seq' => 1, 'role' => 'depot', 'label' => 'Gudang']);
        $this->stop = TripStop::create(['trip_id' => $this->trip->id, 'seq' => 2, 'role' => 'delivery', 'label' => 'Toko A']);
        $this->driverToken = $this->fieldToken($this->driver);
        $this->helperToken = $this->fieldToken($this->helper, self::OTHER_DEVICE);
    }

    /** @param  list<CrewMember>  $crew  the driver crew member first */
    protected function makeTrip(DistributionPlan $plan, array $crew, array $attributes = []): Trip
    {
        $trip = Trip::factory()->create($attributes + [
            'plan_id' => $plan->id, 'vehicle_id' => Vehicle::factory()->create()->id, 'status' => 'assigned',
            'driver_id' => $crew[0]->user_id, 'trip_date' => now()->toDateString(), 'scheduled_depart_at' => now()->addHour(),
        ]);
        foreach ($crew as $i => $member) {
            TripCrew::create(['trip_id' => $trip->id, 'crew_member_id' => $member->id, 'role' => $i === 0 ? 'driver' : 'helper']);
        }

        return $trip;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function ev(string $type, array $payload = [], array $extra = [], ?Trip $trip = null): array
    {
        $trip ??= $this->trip;

        return $extra + [
            'client_event_id' => self::uuid(), 'trip_id' => $trip->id, 'plan_version' => $trip->plan->version, 'type' => $type,
            'client_at' => now()->toIso8601String(), 'payload' => $payload,
        ];
    }

    /** @param  list<array<string, mixed>>  $events */
    protected function batch(array $events, ?string $token = null, ?string $sentAt = null): TestResponse
    {
        $token ??= $this->driverToken;

        return $this->api($token, 'POST', '/field/events/batch', $token === $this->helperToken ? self::OTHER_DEVICE : self::DEVICE, [
            'sentAt' => $sentAt ?? now()->toIso8601String(), 'events' => $events,
        ]);
    }

    /** One event; returns its result row. */
    protected function one(array $event, ?string $token = null): array
    {
        return $this->batch([$event], $token)->assertOk()->json('results.0');
    }

    /** @return list<array{key: string, ok: bool}> */
    protected function answers(array $failing = []): array
    {
        return ChecklistItem::where('is_active', true)->orderBy('sort_order')->pluck('item_key')
            ->map(fn ($key) => ['key' => $key, 'ok' => ! in_array($key, $failing, true)])->all();
    }

    /** Everything the start gate asks for, sent as real events. */
    protected function readyToStart(): void
    {
        $this->assertSame('accepted', $this->one($this->ev('checkin'))['status']);
        $this->assertSame('accepted', $this->one($this->ev('checkin'), $this->helperToken)['status']);
        $this->assertSame('accepted', $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->externalCrew->id]))['status']);
        $this->assertSame('accepted', $this->one($this->ev('checklist.submit', ['items' => $this->answers()]))['status']);
    }

    protected function startTrip(): void
    {
        $this->readyToStart();
        $this->assertSame('accepted', $this->one($this->ev('trip.start'))['status']);
    }
}
