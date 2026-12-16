<?php

namespace Tests\Feature\Field\Reviews;

use App\Domain\Identity\Models\Role;
use Tests\Feature\Field\Assist\FieldAssistTestCase;

/** T-076 (R-3, SECURITY-PLAN `trip:events`): the office read of a trip's field events. Admin 403. */
class OfficeEventsReadTest extends FieldAssistTestCase
{
    public function test_role_matrix(): void
    {
        $uri = "/trips/{$this->trip->id}/events";
        $expect = [Role::SUPER_ADMIN => 200, Role::MANAGER => 200, Role::SUPERVISOR => 200, Role::DIST_ADMIN => 403];
        foreach ($expect as $role => $status) {
            [, $token] = $this->webToken($role, $role.'@example.test');
            $this->api($token, 'GET', $uri, null)->assertStatus($status);
        }
        $this->api($this->driverToken, 'GET', $uri, self::DEVICE)->assertForbidden(); // a field token is not an office token
    }

    public function test_shows_events_rejections_discards_and_flags(): void
    {
        $token = $this->assistToken();
        $assisted = $this->queued('checkin');
        $rejected = $this->queued('stop.arrive', ['stop_id' => $this->depot->id]);
        $discard = [
            'client_event_id' => self::uuid(), 'type' => 'stop.depart', 'trip_id' => $this->trip->id, 'client_at' => now()->subMinutes(3)->toIso8601String(),
            'reason' => 'TIDAK_JADI', 'summary' => 'Berangkat dari gudang',
        ];
        $this->upload($token, [$assisted, $rejected], [$discard])->assertOk();
        $own = $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->externalCrew->id, 'client_at' => now()->toIso8601String()]));
        [, $web] = $this->webToken(Role::SUPERVISOR, 'view.sv@example.test');

        $body = $this->api($web, 'GET', "/trips/{$this->trip->id}/events", null)->assertOk()->json();

        $this->assertSame($this->trip->id, $body['tripId']);
        $byId = collect($body['events'])->keyBy('clientEventId');
        $this->assertCount(3, $byId);
        $this->assertSame('accepted', $byId[$assisted['client_event_id']]['status']);
        $this->assertSame($this->supervisor->id, $byId[$assisted['client_event_id']]['uploadedByAssist']);
        $this->assertSame('assist_upload', $byId[$assisted['client_event_id']]['review']['kind']);
        $this->assertSame('rejected', $byId[$rejected['client_event_id']]['status']);
        $this->assertSame('TRIP_NOT_STARTED', $byId[$rejected['client_event_id']]['code']);
        $this->assertTrue($byId[$own['client_event_id']]['onBehalf']);
        $this->assertSame('on_behalf', $byId[$own['client_event_id']]['review']['kind']);
        $this->assertCount(1, $body['discards']);
        $this->assertSame('TIDAK_JADI', $body['discards'][0]['reason']);
        $this->assertSame($this->supervisor->id, $body['discards'][0]['uploadedByAssist']);
    }

    public function test_unknown_trip_is_404(): void
    {
        [, $token] = $this->webToken(Role::MANAGER, 'mgr@example.test');
        $this->api($token, 'GET', '/trips/'.self::uuid().'/events', null)->assertNotFound();
    }
}
