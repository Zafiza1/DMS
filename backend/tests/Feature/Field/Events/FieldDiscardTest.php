<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldEventDiscard;

/** T-074 (SR-43, ST-43): discard notices need a reason; an accepted event cannot be discarded; a start that is still valid cannot. */
class FieldDiscardTest extends FieldEventTestCase
{
    /** @return array<string, mixed> */
    private function discard(array $extra = [], string $type = 'checkin'): array
    {
        return $extra + [
            'client_event_id' => self::uuid(), 'type' => $type, 'trip_id' => $this->trip->id, 'client_at' => now()->toIso8601String(),
            'reason' => 'SALAH_INPUT', 'summary' => 'Check-in ganda',
        ];
    }

    private function send(array $discards, ?string $token = null)
    {
        return $this->api($token ?? $this->driverToken, 'POST', '/field/events/discards', $token === $this->helperToken ? self::OTHER_DEVICE : self::DEVICE, ['discards' => $discards]);
    }

    public function test_reason_required(): void
    {
        $this->send([$this->discard(['reason' => null])])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        $this->send([$this->discard(['reason' => 'BEBAS'])])->assertStatus(422);
        $this->send([$this->discard(['reason' => 'WIPED_WITH_UNSENT'])])->assertStatus(422);
        $this->send([$this->discard(['reason' => 'LAINNYA'])])->assertStatus(422);
        $this->send([$this->discard(['summary' => ''])])->assertStatus(422);
        $this->assertSame(0, FieldEventDiscard::count());

        $d = $this->discard(['reason' => 'LAINNYA', 'reason_text' => 'HP rusak']);
        $this->send([$d])->assertOk()->assertJsonPath('results.0.status', 'recorded');
        $row = FieldEventDiscard::firstOrFail();
        $this->assertSame([$this->driver->id, 'LAINNYA', 'HP rusak'], [$row->user_id, $row->reason_code, $row->reason_text]);
        $this->assertSame(1, AuditLog::where('action', 'field.event_discarded')->count());
    }

    public function test_idempotent_by_client_event_id(): void
    {
        $d = $this->discard();
        $this->send([$d])->assertOk();
        $this->send([$d])->assertOk()->assertJsonPath('results.0.status', 'duplicate');
        $this->assertSame(1, FieldEventDiscard::count());
    }

    public function test_an_accepted_event_cannot_be_discarded(): void
    {
        $event = $this->ev('checkin');
        $this->one($event);
        $this->send([$this->discard(['client_event_id' => $this->ev('checkin')['client_event_id']]), $this->discard(['client_event_id' => $event['client_event_id']])])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
        $this->assertSame(0, FieldEventDiscard::count(), 'all or nothing');
    }

    public function test_a_rejected_event_may_be_discarded(): void
    {
        $event = $this->ev('stop.arrive', ['stop_id' => $this->stop->id]);
        $this->assertSame('rejected', $this->one($event)['status']);
        $this->send([$this->discard(['client_event_id' => $event['client_event_id']], 'stop.arrive')])->assertOk()->assertJsonPath('results.0.status', 'recorded');
    }

    public function test_trip_start_not_discardable_while_valid(): void
    {
        $this->send([$this->discard([], 'trip.start')])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        $start = $this->ev('trip.start');
        $this->assertSame('rejected', $this->one($start)['status']);
        $this->send([$this->discard(['client_event_id' => $start['client_event_id']], 'trip.start')])->assertOk();

        $this->trip->forceFill(['status' => 'cancelled'])->save();
        $this->send([$this->discard([], 'trip.start')])->assertOk();
    }

    public function test_a_foreign_trip_is_not_found(): void
    {
        $other = $this->makeTrip($this->plan, [$this->helperCrew]);
        $this->send([$this->discard(['trip_id' => $other->id])])->assertNotFound()->assertJsonPath('error.code', 'TRIP_NOT_FOUND');
    }
}
