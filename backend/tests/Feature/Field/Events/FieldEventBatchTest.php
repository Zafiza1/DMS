<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Readiness\Models\TripCheckIn;
use App\Domain\Readiness\Models\TripChecklist;
use App\Models\User;

/** T-074 (API-SPEC 5.10 `POST /field/events/batch`, ADR-0006 D6/D8/D9): ordered, idempotent replay with per-trip blocking. */
class FieldEventBatchTest extends FieldEventTestCase
{
    public function test_idempotent_replay(): void
    {
        $event = $this->ev('checkin');
        $first = $this->one($event);
        $this->assertSame('accepted', $first['status']);

        $again = $this->one($event);
        $this->assertSame('duplicate', $again['status']);
        $this->assertSame('accepted', $again['storedStatus']);
        $this->assertSame($first['serverEventId'], $again['serverEventId']);
        $this->assertSame(1, FieldEvent::where('client_event_id', $event['client_event_id'])->count());
        $this->assertSame(1, TripCheckIn::where('trip_id', $this->trip->id)->count());
    }

    public function test_duplicate_of_a_rejected_event_returns_the_stored_rejection(): void
    {
        $event = $this->ev('trip.start');
        $first = $this->one($event);
        $this->assertSame('rejected', $first['status']);

        $again = $this->one($event);
        $this->assertSame('duplicate', $again['status']);
        $this->assertSame($first['code'], $again['code']);
        $this->assertSame(1, FieldEvent::where('client_event_id', $event['client_event_id'])->count());
    }

    public function test_event_id_reused(): void
    {
        $event = $this->ev('checkin');
        $this->one($event);

        $other = $this->one($this->ev('stop.arrive', ['stop_id' => $this->stop->id], ['client_event_id' => $event['client_event_id']]));
        $this->assertSame('rejected', $other['status']);
        $this->assertSame('EVENT_ID_REUSED', $other['code']);
        $this->assertSame(1, FieldEvent::where('client_event_id', $event['client_event_id'])->count());
    }

    public function test_blocked_after_rejection_same_trip_only(): void
    {
        $other = $this->makeTrip($this->plan, [$this->driverCrew]);
        $results = $this->batch([
            $this->ev('trip.start'), // rejected: nobody checked in, no checklist
            $this->ev('checkin'), // blocked: same trip
            $this->ev('checkin', [], [], $other), // other trip goes on
        ])->assertOk()->json('results');

        $this->assertSame('rejected', $results[0]['status']);
        $this->assertSame('blocked', $results[1]['status']);
        $this->assertSame('DEPENDS_ON_REJECTED_EVENT', $results[1]['code']);
        $this->assertSame('accepted', $results[2]['status']);
        $this->assertSame(3, FieldEvent::count());
    }

    public function test_per_event_plan_version(): void
    {
        $otherPlan = DistributionPlan::factory()->active()->create(['version' => 3]);
        $other = $this->makeTrip($otherPlan, [$this->driverCrew]);
        $results = $this->batch([
            $this->ev('checkin', [], ['plan_version' => 2]), // this trip's plan is at version 1
            $this->ev('checkin', [], ['plan_version' => 3], $other), // its own trip's plan is at 3: fine
        ])->assertOk()->json('results');

        $this->assertSame('rejected', $results[0]['status']);
        $this->assertSame('PLAN_CHANGED', $results[0]['code']);
        $this->assertSame('accepted', $results[1]['status']);
    }

    public function test_stale_version_rejected_after_the_plan_changed(): void
    {
        $event = $this->ev('checkin');
        $this->plan->update(['version' => $this->plan->version + 1]);

        $result = $this->one($event);
        $this->assertSame('rejected', $result['status']);
        $this->assertSame('PLAN_CHANGED', $result['code']);
        $this->assertSame(0, TripCheckIn::count());
    }

    public function test_foreign_ids_not_found(): void
    {
        $this->readyToStart();
        $this->one($this->ev('trip.start'));
        $strangerCrew = CrewMember::factory()->create(['user_id' => $this->account(Role::DRIVER, 'asing@example.test')->id]);
        $foreign = $this->makeTrip($this->plan, [$strangerCrew]);
        $foreignStop = TripStop::create(['trip_id' => $foreign->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'Asing']);

        // A trip that is not the caller's, and a stop of another trip.
        $this->assertSame('TRIP_NOT_FOUND', $this->one($this->ev('checkin', [], [], $foreign))['code']);
        $this->assertSame(0, FieldEvent::where('trip_id', $foreign->id)->count(), 'nothing is stored for a stranger');
        $result = $this->one($this->ev('stop.arrive', ['stop_id' => $foreignStop->id]));
        $this->assertSame(['rejected', 'NOT_FOUND'], [$result['status'], $result['code']]);

        // An upload of another user, of another stop, and one that does not exist.
        $mine = $this->upload($this->driver, $this->stop);
        $theirs = $this->upload($this->helper, $this->stop);
        $elsewhere = $this->upload($this->driver, $this->depot);
        foreach ([$theirs->id, $elsewhere->id, self::uuid()] as $uploadId) {
            $r = $this->one($this->ev('evidence.attach', ['stop_id' => $this->stop->id, 'kind' => 'photo', 'upload_id' => $uploadId]));
            $this->assertSame(['rejected', 'NOT_FOUND'], [$r['status'], $r['code']]);
        }
        $this->assertSame('accepted', $this->one($this->ev('evidence.attach', ['stop_id' => $this->stop->id, 'kind' => 'photo', 'upload_id' => $mine->id]))['status']);
        $this->assertNotNull($mine->fresh()->attached_event_id);

        // Another user's client_event_id is not a collision, and the other user cannot read it.
        $event = $this->ev('stop.arrive', ['stop_id' => $this->depot->id]);
        $this->one($event);
        $this->api($this->helperToken, 'GET', '/field/events/'.$event['client_event_id'], self::OTHER_DEVICE)
            ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
        $r = $this->one($event, $this->helperToken);
        $this->assertSame('accepted', $r['status'], json_encode($r));
    }

    public function test_order_preserved(): void
    {
        $this->readyToStart();
        $ids = [];
        $events = [];
        foreach (['trip.start', 'stop.arrive', 'stop.depart'] as $type) {
            $events[] = $e = $this->ev($type, $type === 'trip.start' ? [] : ['stop_id' => $this->stop->id]);
            $ids[] = $e['client_event_id'];
        }
        // depart before arrive would be refused; the order of the batch is what makes this one pass.
        $results = $this->batch($events)->assertOk()->json('results');

        $this->assertSame($ids, array_column($results, 'client_event_id'));
        $this->assertSame(['accepted', 'accepted', 'accepted'], array_column($results, 'status'));
        $stop = $this->stop->fresh();
        $this->assertTrue($stop->arrived_at->lte($stop->departed_at));

        $reversed = $this->batch([$this->ev('stop.depart', ['stop_id' => $this->depot->id]), $this->ev('stop.arrive', ['stop_id' => $this->depot->id])])->json('results');
        $this->assertSame('rejected', $reversed[0]['status']);
        $this->assertSame('blocked', $reversed[1]['status']);
    }

    public function test_structure_errors_are_422_and_the_batch_is_capped(): void
    {
        $this->api($this->driverToken, 'POST', '/field/events/batch', self::DEVICE, ['sentAt' => now()->toIso8601String(), 'events' => []])
            ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->batch(array_fill(0, 21, $this->ev('checkin')))->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->batch([$this->ev('teleport')])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->batch([$this->ev('checkin', [], ['client_at' => '2026-12-16 10:00:00'])])->assertStatus(422);
        $this->batch([$this->ev('checkin', ['blob' => str_repeat('a', 1_100_000)])])->assertStatus(413)->assertJsonPath('error.code', 'UPLOAD_TOO_LARGE');
        $this->assertSame(0, FieldEvent::count());
    }

    public function test_checklist_payload_is_validated(): void
    {
        $items = $this->answers();
        $dup = $this->one($this->ev('checklist.submit', ['items' => [...$items, $items[0]]]));
        $this->assertSame(['rejected', 'VALIDATION_FAILED'], [$dup['status'], $dup['code']]);
        $bad = $this->one($this->ev('checklist.submit', ['items' => [['key' => $items[0]['key'], 'ok' => 'maybe']]]));
        $this->assertSame('VALIDATION_FAILED', $bad['code']);
        $this->assertSame(0, TripChecklist::count());
    }

    public function test_the_whole_day_in_one_batch(): void
    {
        $this->startTrip();
        $up = $this->upload($this->driver, $this->stop);
        $itemless = ['stop_id' => $this->stop->id, 'result' => 'delivered', 'items' => []];
        $results = $this->batch([
            $this->ev('stop.arrive', ['stop_id' => $this->stop->id]),
            $this->ev('stop.complete', $itemless),
            $this->ev('evidence.attach', ['stop_id' => $this->stop->id, 'kind' => 'photo', 'upload_id' => $up->id]),
            $this->ev('stop.depart', ['stop_id' => $this->stop->id]),
            $this->ev('stop.complete', ['result' => 'failed', 'exception_reason' => 'Toko tutup'] + $itemless), // another result
        ])->assertOk()->json('results');

        $this->assertSame(['accepted', 'accepted', 'accepted', 'accepted', 'rejected'], array_column($results, 'status'), json_encode($results));
        $this->assertSame('STOP_ALREADY_COMPLETED', $results[4]['code']);

        $finish = $this->one($this->ev('trip.finish'));
        $this->assertSame('accepted', $finish['status']);
        $trip = $this->trip->fresh();
        $this->assertSame('returned', $trip->status->value);
        $this->assertNotNull($trip->actual_return_at);
        $this->assertSame('TRIP_STATE_INVALID', $this->one($this->ev('stop.arrive', ['stop_id' => $this->depot->id]))['code']);
    }

    public function test_the_same_result_sent_twice_blocks_nothing(): void
    {
        $this->startTrip();
        $done = ['stop_id' => $this->stop->id, 'result' => 'delivered', 'items' => []];
        $results = $this->batch([
            $this->ev('stop.arrive', ['stop_id' => $this->stop->id]),
            $this->ev('stop.complete', $done),
            $this->ev('stop.complete', $done),
            $this->ev('stop.arrive', ['stop_id' => $this->stop->id]),
            $this->ev('stop.depart', ['stop_id' => $this->stop->id]),
        ])->assertOk()->json('results');

        $this->assertSame(['accepted', 'accepted', 'duplicate', 'duplicate', 'accepted'], array_column($results, 'status'), json_encode($results));
        $this->assertSame('accepted', $results[2]['storedStatus']);
        $this->assertSame(1, FieldEvent::where('type', 'stop.complete')->count());
        $this->assertNotNull($this->stop->fresh()->departed_at);
    }

    public function test_trip_state_codes(): void
    {
        $this->assertSame('TRIP_NOT_STARTED', $this->one($this->ev('stop.arrive', ['stop_id' => $this->stop->id]))['code']);
        $this->assertSame('TRIP_NOT_STARTED', $this->one($this->ev('trip.finish'))['code']);

        $draft = $this->makeTrip($this->plan, [$this->driverCrew], ['status' => 'planned']);
        $this->assertSame('TRIP_NOT_ASSIGNED', $this->one($this->ev('checkin', [], [], $draft))['code']);
        $pending = $this->makeTrip(DistributionPlan::factory()->create(), [$this->driverCrew]);
        $this->assertSame('TRIP_NOT_ASSIGNED', $this->one($this->ev('checkin', [], [], $pending))['code']);

        $cancelled = $this->makeTrip($this->plan, [$this->driverCrew], ['status' => 'cancelled']);
        $this->assertSame('TRIP_CANCELLED', $this->one($this->ev('checkin', [], [], $cancelled))['code']);

        $soon = $this->makeTrip($this->plan, [$this->driverCrew], ['scheduled_depart_at' => now()->addHours(5)]);
        $this->assertSame('CHECKIN_TOO_EARLY', $this->one($this->ev('checkin', [], [], $soon))['code']);
    }

    public function test_events_after_the_start_and_the_start_twice(): void
    {
        $this->startTrip();
        $this->assertSame('TRIP_ALREADY_STARTED', $this->one($this->ev('trip.start'))['code']);
        $this->assertSame('TRIP_STATE_INVALID', $this->one($this->ev('checkin'))['code']);
        $this->assertSame('TRIP_STATE_INVALID', $this->one($this->ev('checklist.submit', ['items' => $this->answers()]))['code']);
        $this->assertSame('rejected', $this->one($this->ev('stop.depart', ['stop_id' => $this->stop->id]))['status']);
    }

    public function test_session_and_event_result(): void
    {
        $event = $this->ev('checkin');
        $this->one($event);
        $this->api($this->driverToken, 'GET', '/field/events/'.$event['client_event_id'])->assertOk()
            ->assertJsonPath('status', 'accepted')->assertJsonPath('type', 'checkin')->assertJsonPath('onBehalf', false)->assertJsonPath('review', null);
        $this->api($this->driverToken, 'GET', '/field/session')->assertOk()->assertJsonPath('userId', $this->driver->id);
    }

    private function upload(User $user, TripStop $stop): FieldUpload
    {
        return FieldUpload::factory()->create(['user_id' => $user->id, 'trip_id' => $this->trip->id, 'stop_id' => $stop->id, 'kind' => 'photo']);
    }
}
