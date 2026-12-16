<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\TripCrew;

/** T-074 (SR-44, SOD-12): on-behalf events only for a login-less crew member of the same trip, never start or finish. */
class FieldOnBehalfTest extends FieldEventTestCase
{
    public function test_with_login_refused(): void
    {
        $result = $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->helperCrew->id]));
        $this->assertSame(['rejected', 'ON_BEHALF_NOT_ALLOWED'], [$result['status'], $result['code']]);
        $this->assertSame(0, FieldEventReview::count());
    }

    public function test_other_trip_refused(): void
    {
        $otherTrip = $this->makeTrip($this->plan, [$this->driverCrew]);
        $result = $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->externalCrew->id], $otherTrip));
        $this->assertSame('ON_BEHALF_NOT_ALLOWED', $result['code']);
        $unknown = $this->one($this->ev('checkin', [], ['on_behalf_of' => self::uuid()]));
        $this->assertSame('ON_BEHALF_NOT_ALLOWED', $unknown['code']);
        $this->assertNull(FieldEvent::where('client_event_id', $unknown['client_event_id'])->value('on_behalf_of'), 'a foreign id never reaches the foreign key');
    }

    public function test_start_refused(): void
    {
        $this->readyToStart();
        foreach (['trip.start', 'trip.finish', 'checklist.submit'] as $type) {
            $result = $this->one($this->ev($type, $type === 'checklist.submit' ? ['items' => $this->answers()] : [], ['on_behalf_of' => $this->externalCrew->id]));
            $this->assertSame(['rejected', 'ON_BEHALF_NOT_ALLOWED'], [$result['status'], $result['code']], $type);
        }
        $this->assertNull($this->trip->fresh()->actual_depart_at);
    }

    public function test_flagged_on_board(): void
    {
        $result = $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->externalCrew->id]));
        $this->assertSame('accepted', $result['status']);
        $this->assertTrue($result['onBehalf']);

        $event = FieldEvent::findOrFail($result['serverEventId']);
        $this->assertTrue($event->on_behalf);
        $this->assertSame($this->externalCrew->id, $event->on_behalf_of);
        $this->assertSame($this->driver->id, $event->user_id, 'recorded_by is the caller');
        $review = FieldEventReview::where('field_event_id', $event->id)->firstOrFail();
        $this->assertTrue($review->needs_review);
        $this->api($this->driverToken, 'GET', '/field/events/'.$event->client_event_id)->assertOk()
            ->assertJsonPath('onBehalf', true)->assertJsonPath('review.needsReview', true);
    }

    public function test_only_the_driver_records_for_someone_else(): void
    {
        $other = CrewMember::factory()->helper()->create(['user_id' => null]);
        TripCrew::create(['trip_id' => $this->trip->id, 'crew_member_id' => $other->id, 'role' => 'helper']);
        $result = $this->one($this->ev('checkin', [], ['on_behalf_of' => $other->id]), $this->helperToken);
        $this->assertSame('ON_BEHALF_NOT_ALLOWED', $result['code']);
    }
}
