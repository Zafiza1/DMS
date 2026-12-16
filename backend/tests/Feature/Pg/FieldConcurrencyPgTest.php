<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Events\Services\FieldEventProcessor;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Readiness\Models\ChecklistItem;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-074 on PostgreSQL (ADR-0006 D8): events of one trip serialise under the trip row lock, a rejection is stored after its
 * savepoint rolled back (a failed effect must not poison the transaction), and uuid keys flow through every query.
 *
 * The lock is proven by the SQL order (FOR UPDATE on the trip before the first write; a real parallel race needs two
 * processes and committed data, which the append-only event log forbids cleaning up). Two devices are two callers of one
 * trip; the second sees the first one's effects and is refused for it.
 */
#[Group('pgsql')]
class FieldConcurrencyPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private User $driver;

    private User $helper;

    private Trip $trip;

    private TripStop $stop;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->driver = $this->user(Role::DRIVER);
        $this->helper = $this->user(Role::HELPER);
        $driverCrew = CrewMember::factory()->create(['user_id' => $this->driver->id]);
        $helperCrew = CrewMember::factory()->helper()->create(['user_id' => $this->helper->id]);
        $plan = DistributionPlan::factory()->active()->create();
        $this->trip = Trip::factory()->create([
            'plan_id' => $plan->id, 'vehicle_id' => Vehicle::factory()->create()->id, 'status' => 'assigned', 'driver_id' => $this->driver->id,
            'trip_date' => now()->toDateString(), 'scheduled_depart_at' => now()->addHour(),
        ]);
        TripCrew::create(['trip_id' => $this->trip->id, 'crew_member_id' => $driverCrew->id, 'role' => 'driver']);
        TripCrew::create(['trip_id' => $this->trip->id, 'crew_member_id' => $helperCrew->id, 'role' => 'helper']);
        $this->stop = TripStop::create(['trip_id' => $this->trip->id, 'seq' => 1, 'role' => 'delivery', 'label' => 'Toko']);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', $role)->pluck('id'));

        return $user->fresh();
    }

    /** @return array<string, mixed> */
    private function ev(string $type, array $payload = []): array
    {
        return [
            'client_event_id' => (string) Str::uuid(), 'trip_id' => $this->trip->id, 'plan_version' => $this->trip->plan->version, 'type' => $type,
            'client_at' => now()->toIso8601String(), 'payload' => $payload,
        ];
    }

    /** @return array<string, mixed> */
    private function send(User $user, array $event): array
    {
        return app(FieldEventProcessor::class)->processBatch($user, null, Carbon::now(), [$event])[0];
    }

    /** @return list<string> the SQL run while `$fn` runs */
    private function sqlOf(callable $fn): array
    {
        $log = [];
        DB::listen(function ($query) use (&$log) {
            $log[] = strtolower($query->sql);
        });
        $fn();

        return $log;
    }

    public function test_two_devices_same_trip(): void
    {
        $first = null;
        $sql = $this->sqlOf(function () use (&$first) {
            $first = $this->send($this->driver, $this->ev('checkin'));
        });
        $this->assertSame('accepted', $first['status']);
        $lock = array_key_first(array_filter($sql, fn ($q) => str_contains($q, 'from "trips"') && str_contains($q, 'for update')));
        $insert = array_key_first(array_filter($sql, fn ($q) => str_contains($q, 'insert into "field_events"')));
        $this->assertNotNull($lock, 'the event takes FOR UPDATE on the trip row');
        $this->assertLessThan($insert, $lock, 'and takes it before anything is written');

        $second = $this->send($this->helper, $this->ev('checkin'));
        $this->assertSame('accepted', $second['status']);

        $items = ChecklistItem::where('is_active', true)->pluck('item_key')->map(fn ($k) => ['key' => $k, 'ok' => true])->all();
        $this->assertSame('accepted', $this->send($this->driver, $this->ev('checklist.submit', ['items' => $items]))['status']);

        // Device A starts; device B (same trip, another user) replays a start and is refused for what A did.
        $start = $this->ev('trip.start');
        $this->assertSame('accepted', $this->send($this->driver, $start)['status']);
        $late = $this->send($this->driver, $this->ev('trip.start'));
        $this->assertSame(['rejected', 'TRIP_ALREADY_STARTED'], [$late['status'], $late['code']]);
        $this->assertSame('duplicate', $this->send($this->driver, $start)['status']);
        $this->assertSame('in_transit', $this->trip->fresh()->status->value);
        $this->assertSame(1, FieldEvent::where('trip_id', $this->trip->id)->where('type', 'trip.start')->where('status', 'accepted')->count());
    }

    public function test_a_failed_effect_is_stored_as_rejected_after_its_savepoint_rolled_back(): void
    {
        $result = $this->send($this->driver, $this->ev('stop.arrive', ['stop_id' => $this->stop->id]));
        $this->assertSame(['rejected', 'TRIP_NOT_STARTED'], [$result['status'], $result['code']]);
        $row = FieldEvent::findOrFail($result['serverEventId']);
        $this->assertSame('rejected', $row->status);
        $this->assertSame($this->stop->id, $row->stop_id);

        $foreign = $this->send($this->driver, $this->ev('stop.arrive', ['stop_id' => (string) Str::uuid()]));
        $this->assertSame('TRIP_NOT_STARTED', $foreign['code']);
        $this->assertNull(FieldEvent::findOrFail($foreign['serverEventId'])->stop_id);

        // The transaction is still usable after the rolled back savepoints.
        $this->assertSame(2, FieldEvent::where('trip_id', $this->trip->id)->count());
    }
}
