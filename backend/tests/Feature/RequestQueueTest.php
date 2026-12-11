<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-029: Distribution queue — GET /requests filters, queue sorts and linked plan (FR-010, SCR-02). */
class RequestQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    /** @param  array<string, mixed>  $attributes */
    private function validated(array $attributes = []): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo(10, 'general', 50)->create($attributes + ['status' => 'validated']);
    }

    /** @return list<string> request codes in response order */
    private function codes(string $query): array
    {
        return array_column($this->actingAs($this->planner)->getJson('/api/v1/requests?'.$query)->assertOk()->json('data'), 'code');
    }

    public function test_priority_sort_puts_emergencies_first_then_priority_then_deadline(): void
    {
        $low = $this->validated(['priority' => 'low', 'needed_by' => '2026-12-08 08:00:00']);
        $normalLate = $this->validated(['priority' => 'normal', 'needed_by' => '2026-12-20 08:00:00']);
        $normalSoon = $this->validated(['priority' => 'normal', 'needed_by' => '2026-12-09 08:00:00']);
        $normalNone = $this->validated(['priority' => 'normal', 'needed_by' => null]);
        $urgent = $this->validated(['priority' => 'urgent', 'needed_by' => '2026-12-30 08:00:00']);
        $emergency = $this->validated(['priority' => 'low', 'is_emergency' => true, 'emergency_reason' => 'Gas habis', 'needed_by' => null]);
        $this->validated(['status' => 'in_review', 'priority' => 'urgent']); // not in the validated queue

        $this->assertSame(
            [$emergency->code, $urgent->code, $normalSoon->code, $normalLate->code, $normalNone->code, $low->code],
            $this->codes('status=validated&sort=priority'),
        );

        $this->assertSame(
            [$low->code, $normalSoon->code, $normalLate->code, $urgent->code, $emergency->code, $normalNone->code],
            $this->codes('status=validated&sort=needed_by'),
        );
    }

    public function test_queue_sort_pages_with_a_cursor_without_gaps_or_repeats(): void
    {
        foreach (range(1, 7) as $i) {
            $this->validated(['priority' => $i % 2 ? 'high' : 'normal', 'needed_by' => $i % 3 ? "2026-12-1{$i} 08:00:00" : null]);
        }
        $all = $this->codes('status=validated&sort=priority&limit=100');

        $seen = [];
        $cursor = null;
        do {
            $page = $this->actingAs($this->planner)->getJson('/api/v1/requests?status=validated&sort=priority&limit=3'.($cursor ? "&cursor={$cursor}" : ''))->assertOk();
            $seen = [...$seen, ...array_column($page->json('data'), 'code')];
            $cursor = $page->json('meta.next_cursor');
        } while ($cursor !== null);

        $this->assertCount(7, $all);
        $this->assertSame($all, $seen);
    }

    public function test_filters_by_dept_priority_overdue_region_and_plan(): void
    {
        $sales = Department::where('code', 'SALES')->firstOrFail();
        $other = Department::where('code', '!=', 'SALES')->firstOrFail();

        $north = $this->validated(['department_id' => $sales->id, 'priority' => 'high', 'needed_by' => now()->subDay()]);
        $north->locations()->update(['location_name' => 'Gudang Gresik Utara', 'address' => 'Jl. Raya 1']);
        $south = $this->validated(['department_id' => $other->id, 'priority' => 'normal', 'needed_by' => now()->addDays(3)]);
        $south->locations()->update(['location_name' => 'Depo Tuban', 'address' => 'Kawasan 100% Industri']);

        $this->assertSame([$north->code], $this->codes('status=validated&dept=SALES'));
        $this->assertSame([$north->code], $this->codes('status=validated&priority=high,urgent'));
        $this->assertEqualsCanonicalizing([$north->code, $south->code], $this->codes('status=validated&priority=high,normal'));
        $this->assertSame([$north->code], $this->codes('status=validated&overdue=1'));
        $this->assertSame([$north->code], $this->codes('status=validated&region=gresik'));
        $this->assertSame([$south->code], $this->codes('status=validated&region=TUBAN'));
        $this->assertSame([], $this->codes('status=validated&region=100%25x'), 'LIKE wildcards in the needle are literal');

        $plan = DistributionPlan::factory()->create(['status' => 'draft']);
        Shipment::factory()->create(['plan_id' => $plan->id, 'distribution_request_id' => $north->id]);
        $cancelled = DistributionPlan::factory()->create(['status' => 'cancelled']);
        Shipment::factory()->create(['plan_id' => $cancelled->id, 'distribution_request_id' => $south->id]);

        $this->assertSame([$north->code], $this->codes('status=validated&inPlan=1'));
        $this->assertSame([$south->code], $this->codes('status=validated&inPlan=0'));

        $rows = collect($this->actingAs($this->planner)->getJson('/api/v1/requests?status=validated')->json('data'))->keyBy('code');
        $this->assertSame(['id' => $plan->id, 'code' => $plan->code, 'status' => 'draft'], $rows[$north->code]['linkedPlan']);
        $this->assertNull($rows[$south->code]['linkedPlan'], 'a cancelled plan does not hold the request');
    }

    public function test_invalid_queue_parameters_are_rejected(): void
    {
        foreach (['sort=random', 'limit=500', 'region=x', 'overdue=maybe', 'dueBefore=garbage', 'dueAfter=31-31-2026'] as $query) {
            $this->actingAs($this->planner)->getJson('/api/v1/requests?'.$query)->assertUnprocessable();
        }
    }

    public function test_due_before_accepts_the_queue_ui_utc_instant(): void
    {
        $inside = $this->validated(['needed_by' => '2026-12-07 16:00:00']);
        $this->validated(['needed_by' => '2026-12-07 18:00:00']);

        // End of 7 Dec in Asia/Jakarta (UTC+7), as the queue page sends it.
        $this->assertSame([$inside->code], $this->codes('status=validated&dueBefore=2026-12-07T16:59:59.999Z'));
    }

    public function test_request_view_holders_see_every_request(): void
    {
        $sales = User::where('email', 'distadmin@dms.local')->firstOrFail();
        $mine = $this->validated(['requester_user_id' => $sales->id, 'department_id' => $sales->department_id, 'priority' => 'urgent']);
        $other = $this->validated(['priority' => 'low']);

        // No owner or department scoping any more (SP §5.1): every request:view holder reads every request.
        $codes = array_column($this->actingAs($sales)->getJson('/api/v1/requests?sort=priority')->assertOk()->json('data'), 'code');
        $this->assertSame([$mine->code, $other->code], $codes, 'urgent before low: the sort=priority order is kept');
    }
}
