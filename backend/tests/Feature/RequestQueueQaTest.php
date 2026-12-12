<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Independent QA probes for T-029 (GET /requests queue). */
class RequestQueueQaTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    private function mk(array $a = []): DistributionRequest
    {
        return DistributionRequest::factory()->withCargo(10, 'general', 50)->create($a + ['status' => 'validated']);
    }

    private function q(string $q, ?User $u = null)
    {
        return $this->actingAs($u ?? $this->planner)->getJson('/api/v1/requests?'.$q);
    }

    public function test_ties_and_prev_cursor_roundtrip(): void
    {
        foreach (range(1, 9) as $i) {
            $this->mk(['priority' => 'normal', 'needed_by' => $i % 2 ? '2026-12-20 08:00:00' : null]);
        }
        foreach (['priority', 'needed_by'] as $sort) {
            $all = array_column($this->q("sort={$sort}&limit=100")->json('data'), 'code');
            $this->assertCount(9, $all);
            $pages = [];
            $cursor = null;
            $prev = [];
            do {
                $r = $this->q("sort={$sort}&limit=4".($cursor ? "&cursor={$cursor}" : ''))->assertOk();
                $pages[] = array_column($r->json('data'), 'code');
                $prev[] = $r->json('meta.prev_cursor');
                $cursor = $r->json('meta.next_cursor');
            } while ($cursor);
            $this->assertSame($all, array_merge(...$pages));
            // walk back from the last page
            $back = $this->q("sort={$sort}&limit=4&cursor=".$prev[count($prev) - 1])->assertOk();
            $this->assertSame($pages[count($pages) - 2], array_column($back->json('data'), 'code'));
        }
    }

    public function test_limit_boundaries_and_priority_compat(): void
    {
        $a = $this->mk(['priority' => 'urgent']);
        $this->mk(['priority' => 'low']);
        $this->q('limit=100')->assertOk();
        $this->q('limit=0')->assertUnprocessable();
        $this->assertSame([$a->code], array_column($this->q('priority=urgent')->json('data'), 'code'));
        $this->assertSame([], $this->q('priority=bogus')->json('data'));
        $this->q('priority[]=urgent')->assertStatus(422);
        $this->q('priority=')->assertOk();
    }

    public function test_no_n_plus_one(): void
    {
        $count = function (int $n) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->q('sort=priority&limit=50')->assertOk();

            return count(DB::getQueryLog());
        };
        $first = $this->mk();
        $plan = DistributionPlan::factory()->create(['status' => 'draft']);
        Shipment::factory()->create(['plan_id' => $plan->id, 'distribution_request_id' => $first->id]);
        $count(0); // warm-up: the acting user's roles and permissions are read once and then cached on the model
        $base = $count(1);
        foreach (range(1, 15) as $i) {
            $r = $this->mk();
            $p = DistributionPlan::factory()->create(['status' => 'draft']);
            Shipment::factory()->create(['plan_id' => $p->id, 'distribution_request_id' => $r->id]);
        }
        $this->assertSame($base, $count(16), 'query count must not grow with rows');
    }

    public function test_linked_plan_picks_live_plan_not_cancelled_and_handles_cancelled_shipment(): void
    {
        $r = $this->mk();
        $old = DistributionPlan::factory()->create(['status' => 'cancelled']);
        Shipment::factory()->create(['plan_id' => $old->id, 'distribution_request_id' => $r->id]);
        $live = DistributionPlan::factory()->create(['status' => 'active']);
        Shipment::factory()->create(['plan_id' => $live->id, 'distribution_request_id' => $r->id]);
        $row = $this->q('')->json('data.0');
        $this->assertSame($live->id, $row['linkedPlan']['id']);

        // cancelled shipment inside a live plan: does the request still count as "in plan"?
        $r2 = $this->mk();
        $p2 = DistributionPlan::factory()->create(['status' => 'draft']);
        Shipment::factory()->create(['plan_id' => $p2->id, 'distribution_request_id' => $r2->id, 'status' => 'cancelled']);
        $rows = collect($this->q('')->json('data'))->keyBy('code');
        $this->assertNull($rows[$r2->code]['linkedPlan'], 'a cancelled shipment does not hold the request in the plan');
        $inPlan = array_column($this->q('inPlan=1')->json('data'), 'code');
        $this->assertNotContains($r2->code, $inPlan);
    }

    public function test_overdue_excludes_finished_requests(): void
    {
        foreach (['closed', 'cancelled', 'rejected'] as $status) {
            $this->mk(['status' => $status, 'needed_by' => now()->subDays(5)]);
        }
        $open = $this->mk(['status' => 'validated', 'needed_by' => now()->subDays(1)]);
        $this->assertSame([$open->code], array_column($this->q('overdue=1')->json('data'), 'code'));
    }

    public function test_approver_scope_and_region_wildcards(): void
    {
        // No department scoping (SP §5.1): a request:view holder sees requests of every department.
        $sales = Department::where('code', 'SALES')->firstOrFail();
        $purchasing = Department::where('code', 'PURCHASING')->firstOrFail();
        $a = $this->mk(['department_id' => $sales->id]);
        $b = $this->mk(['department_id' => $purchasing->id]);
        foreach (['distadmin@dms.local', 'manager@dms.local'] as $email) {
            $codes = array_column($this->q('limit=100', User::where('email', $email)->firstOrFail())->json('data'), 'code');
            $this->assertContains($a->code, $codes, "{$email} sees SALES");
            $this->assertContains($b->code, $codes, "{$email} sees PURCHASING");
        }
        $r = $this->mk();
        $r->locations()->update(['location_name' => 'Gudang_A\\B', 'address' => 'x']);
        $this->assertCount(1, $this->q('region='.urlencode('a\\b'))->json('data'));
        $this->assertCount(0, $this->q('region='.urlencode('_u'))->json('data') ?: [], 'underscore literal');
    }

    public function test_emergency_flag_sorts_first_even_if_low(): void
    {
        $this->mk(['priority' => 'urgent', 'needed_by' => '2026-12-01 00:00:00']);
        $e = $this->mk(['priority' => 'low', 'is_emergency' => true, 'emergency_reason' => 'x']);
        $this->assertSame($e->code, $this->q('sort=priority')->json('data.0.code'));
        $this->assertSame($e->code, $this->q('sort=priority&emergency=1')->json('data.0.code'));
    }
}
