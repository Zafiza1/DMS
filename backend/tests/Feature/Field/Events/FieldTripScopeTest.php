<?php

namespace Tests\Feature\Field\Events;

use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Readiness\Models\ChecklistItem;
use Illuminate\Support\Facades\DB;

/** T-074 (SR-41, API-SPEC 5.10 `GET /field/trips`): a user sees only own trips; `since` returns changes and `removed[]`. */
class FieldTripScopeTest extends FieldEventTestCase
{
    public function test_a_user_sees_only_own_trips(): void
    {
        $stranger = CrewMember::factory()->create(['user_id' => $this->account(Role::DRIVER, 'asing@example.test')->id]);
        $foreign = $this->makeTrip($this->plan, [$stranger]);

        $list = $this->api($this->driverToken, 'GET', '/field/trips')->assertOk();
        $this->assertSame([$this->trip->id], array_column($list->json('trips'), 'id'));
        $this->assertNotNull($list->json('serverTime'));

        $this->api($this->driverToken, 'GET', '/field/trips/'.$foreign->id)->assertNotFound()->assertJsonPath('error.code', 'TRIP_NOT_FOUND');
        $this->api($this->driverToken, 'GET', '/field/trips/'.self::uuid())->assertNotFound()->assertJsonPath('error.code', 'TRIP_NOT_FOUND');
        $this->api($this->driverToken, 'GET', '/field/trips/not-a-uuid')->assertNotFound();
        // The helper is on the crew of the first trip only; planned (not yet assigned) trips are not listed.
        $this->makeTrip($this->plan, [$this->driverCrew], ['status' => 'planned']);
        $this->assertCount(1, $this->api($this->helperToken, 'GET', '/field/trips', self::OTHER_DEVICE)->json('trips'));
        $this->assertCount(1, $this->api($this->driverToken, 'GET', '/field/trips')->json('trips'));
    }

    public function test_list_and_detail_carry_the_active_checklist_template(): void
    {
        $active = ChecklistItem::where('is_active', true)->orderBy('sort_order')->orderBy('item_key')->get();
        ChecklistItem::where('item_key', $active->last()->item_key)->update(['is_active' => false]);
        $expected = $active->slice(0, -1)->map(fn ($i) => ['key' => $i->item_key, 'label' => $i->label, 'critical' => (bool) $i->critical])->values()->all();

        $this->assertNotEmpty($expected);
        $this->assertSame($expected, $this->api($this->driverToken, 'GET', '/field/trips')->assertOk()->json('checklistTemplate'));
        $this->assertSame($expected, $this->api($this->driverToken, 'GET', '/field/trips/'.$this->trip->id)->assertOk()->json('checklistTemplate'));
    }

    public function test_trip_shape_and_detail(): void
    {
        $res = $this->api($this->helperToken, 'GET', '/field/trips/'.$this->trip->id, self::OTHER_DEVICE)->assertOk();
        $trip = $res->json('trip');

        $this->assertSame($this->plan->version, $trip['planVersion']);
        $this->assertSame('assigned', $trip['status']);
        $this->assertCount(3, $trip['crew']);
        $this->assertSame(['name', 'role'], array_values(array_intersect(array_keys($trip['crew'][0]), ['name', 'role'])), 'no phone or licence of crew');
        $this->assertArrayNotHasKey('phone', $trip['crew'][0]);
        $this->assertSame([1, 2], array_column($trip['stops'], 'seq'));
        $this->assertFalse($trip['readiness']['startable']);
        $this->assertContains('CHECKLIST_INCOMPLETE', $trip['readiness']['reasons']);
        $this->assertSame([], $trip['events']);
    }

    public function test_since_returns_changed_trips_and_removed_ids(): void
    {
        $this->travel(2)->minutes();
        $since = now()->toIso8601String();
        $this->assertSame([], $this->api($this->driverToken, 'GET', '/field/trips?since='.urlencode($since))->json('trips'));

        $this->travel(1)->minutes();
        $this->one($this->ev('checkin'));
        $changed = $this->api($this->driverToken, 'GET', '/field/trips?since='.urlencode($since))->assertOk();
        $this->assertSame([$this->trip->id], array_column($changed->json('trips'), 'id'));
        $this->assertTrue($changed->json('trips.0.crew.0.checkedIn'));

        $gone = $this->makeTrip($this->plan, [$this->driverCrew]);
        TripAssignmentHistory::query()->forceCreate([
            'trip_id' => $gone->id, 'crew_member_id' => $this->helperCrew->id, 'user_id' => $this->helper->id, 'role' => 'helper',
            'assigned_at' => now()->subDay(), 'removed_at' => now(),
        ]);
        DB::table('trip_crew')->where('trip_id', $gone->id)->delete();
        $removed = $this->api($this->helperToken, 'GET', '/field/trips?since='.urlencode($since), self::OTHER_DEVICE)->assertOk();
        $this->assertSame([$gone->id], $removed->json('removed'));
        $this->api($this->driverToken, 'GET', '/field/trips?since=not-a-date')->assertStatus(422);
    }
}
