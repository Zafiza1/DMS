<?php

namespace Tests\Feature;

use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Trips\Services\FieldTripQuery;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\Support\PlanFixtures;
use Tests\TestCase;

/** The SPK exists after the approval; its crew is chosen from the people present that day (owner decision 2026-12-31). */
class WorkOrderTest extends TestCase
{
    use PlanFixtures, RefreshDatabase;

    private Trip $trip;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 01:00:00')); // 08:00 WIB
        $this->seed(DmsSeeder::class);
        CrewMember::query()->update(['is_active' => false]);
        $this->trip = $this->approvedWithoutCrew();
    }

    private function approvedWithoutCrew(): Trip
    {
        $plan = $this->draftPlan();
        Trip::where('plan_id', $plan['id'])->sole()->crew()->delete();
        $this->assertNull(Trip::where('plan_id', $plan['id'])->sole()->spk_no);
        $this->actingAs($this->seededUser('supervisor@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/submit")->assertOk();
        $this->actingAs($this->seededUser('manager@dms.local'))->postJson("/api/v1/plans/{$plan['id']}/approve", $this->reviewedToken($plan['id']))->assertOk();

        return Trip::where('plan_id', $plan['id'])->sole();
    }

    private function person(string $name, ?User $login = null): CrewMember
    {
        return CrewMember::factory()->create(['name' => $name, 'user_id' => $login?->id, 'is_active' => true]);
    }

    private function login(?string $seenAt = null): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::DRIVER)->firstOrFail());
        if ($seenAt !== null) {
            FieldDevice::factory()->create(['user_id' => $user->id, 'last_seen_at' => Carbon::parse($seenAt)]);
        }

        return $user->fresh();
    }

    private function present(CrewMember $member, bool $present = true): void
    {
        $this->actingAs($this->seededUser('supervisor@dms.local'))->putJson("/api/v1/attendance/{$member->id}", ['present' => $present])->assertOk();
    }

    /** @param  array<string, string>  $crew  crew member id => role */
    private function choose(array $crew, ?Trip $trip = null): TestResponse
    {
        $trip = ($trip ?? $this->trip)->fresh();

        return $this->actingAs($this->seededUser('supervisor@dms.local'))->putJson("/api/v1/work-orders/{$trip->id}/crew", [
            'expected_updated_at' => $trip->updated_at->toIso8601String(),
            'crew' => array_map(fn ($id, $role) => ['crew_member_id' => $id, 'role' => $role], array_keys($crew), $crew),
        ]);
    }

    public function test_an_approved_plan_gives_every_trip_a_work_order_without_a_crew(): void
    {
        $this->assertMatchesRegularExpression('/\ASPK-\d{6}\z/', $this->trip->spk_no);
        $list = $this->getJson('/api/v1/work-orders?crew=missing')->assertOk()->json('data');
        $this->assertSame([$this->trip->spk_no], array_column($list, 'spkNo'));
        $this->getJson("/api/v1/work-orders/{$this->trip->id}")->assertOk()
            ->assertJsonPath('data.canChooseCrew', true)->assertJsonPath('data.goods.0.qty', 100)->assertJsonPath('data.route', ['Gudang', 'Toko']);
    }

    public function test_present_is_the_field_app_today_or_the_mark_of_the_office(): void
    {
        $today = $this->person('A app hari ini', $this->login('2026-12-09 17:30:00')); // 00:30 WIB on the 10th
        $yesterday = $this->person('B app kemarin', $this->login('2026-12-09 16:30:00'));
        $marked = $this->person('C dicatat');
        $sentHome = $this->person('D pulang', $this->login('2026-12-10 00:10:00'));
        $this->present($marked);
        $this->present($sentHome, false);

        $board = collect($this->getJson('/api/v1/attendance')->assertOk()->assertJsonPath('meta.date', '2026-12-10')->json('data'))->keyBy('crewMemberId');
        $this->assertSame([true, 'app'], [$board[$today->id]['present'], $board[$today->id]['source']]);
        $this->assertFalse($board[$yesterday->id]['present']);
        $this->assertSame([true, 'office'], [$board[$marked->id]['present'], $board[$marked->id]['source']]);
        $this->assertFalse($board[$sentHome->id]['present']);

        $options = $this->getJson("/api/v1/work-orders/{$this->trip->id}/crew-options")->assertOk()->json('data');
        $this->assertSame([$today->id, $marked->id], array_column($options, 'crewMemberId'));

        $this->travel(1)->days();
        $this->assertSame([], array_column($this->getJson("/api/v1/work-orders/{$this->trip->id}/crew-options")->json('data'), 'crewMemberId'), 'a new day starts empty');
    }

    public function test_the_chosen_driver_gets_the_trip_and_a_replaced_one_loses_it(): void
    {
        [$first, $second] = [$this->login('2026-12-10 00:10:00'), $this->login('2026-12-10 00:20:00')];
        [$ali, $budi, $helper] = [$this->person('Ali', $first), $this->person('Budi', $second), $this->person('Kernet')];
        $this->present($helper);

        $this->choose([$ali->id => 'driver', $helper->id => 'helper'])->assertOk()->assertJsonCount(2, 'data.crew');
        $this->assertSame($first->id, $this->trip->fresh()->driver_id);
        $query = app(FieldTripQuery::class);
        $this->assertCount(1, $query->list($first, null)['trips']);

        $since = now();
        $this->travel(5)->minutes();
        $this->choose([$budi->id => 'driver', $helper->id => 'helper'])->assertOk();
        $this->assertSame($second->id, $this->trip->fresh()->driver_id);
        $this->assertSame([$this->trip->id], $query->list($first, $since)['removed']);
        $this->assertCount(1, $query->list($second, $since)['trips']);
    }

    public function test_who_is_absent_on_leave_or_busy_cannot_be_chosen(): void
    {
        $absent = $this->person('Tidak Hadir');
        $this->choose([$absent->id => 'driver'])->assertUnprocessable()->assertJsonPath('error.code', 'CREW_NOT_PRESENT');

        $onLeave = $this->person('Sedang Cuti');
        CrewLeave::factory()->create(['crew_member_id' => $onLeave->id, 'from_date' => '2026-12-10', 'to_date' => '2026-12-10']);
        $this->present($onLeave);
        $this->choose([$onLeave->id => 'driver'])->assertUnprocessable()->assertJsonPath('error.code', 'BUSINESS_RULE_VIOLATION');

        $busy = $this->person('Sibuk');
        $this->present($busy);
        $this->choose([$busy->id => 'driver'])->assertOk();
        $other = $this->approvedWithoutCrew();
        $this->choose([$busy->id => 'driver'], $other)->assertUnprocessable()->assertJsonPath('validation.violations.0.code', 'CREW_DOUBLE_BOOKED');
        $this->assertSame(0, $other->crew()->count());
    }

    public function test_one_driver_before_departure_and_no_stale_page(): void
    {
        [$a, $b] = [$this->person('A'), $this->person('B')];
        $this->present($a);
        $this->present($b);
        $this->choose([$a->id => 'helper'])->assertUnprocessable();
        $this->choose([$a->id => 'driver', $b->id => 'driver'])->assertUnprocessable();
        $this->putJson("/api/v1/work-orders/{$this->trip->id}/crew", ['expected_updated_at' => '2026-01-01T00:00:00Z', 'crew' => [['crew_member_id' => $a->id, 'role' => 'driver']]])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        $this->trip->update(['status' => 'in_transit', 'actual_depart_at' => now()]);
        $this->choose([$a->id => 'driver'])->assertStatus(409)->assertJsonPath('error.code', 'TRIP_STATE_INVALID');
    }
}
