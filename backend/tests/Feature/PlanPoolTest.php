<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Department;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-068: GET /plans/pool filters, meta and remaining quantities (FR-012a). */
class PlanPoolTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
    }

    private function order(array $attrs = [], string $class = 'general', float $qty = 10): DistributionRequest
    {
        if (($attrs['source'] ?? null) === 'erp') {
            // An ERP row carries its full ERP identity (distribution_requests_erp_key_check, enforced on PostgreSQL).
            $attrs += ['erp_system' => 'ERP-TEST', 'erp_doc_type' => 'SO', 'erp_doc_no' => $attrs['code'] ?? uniqid('SO-'), 'erp_revision' => 0];
        }

        return DistributionRequest::factory()->withCargo($qty, $class, 100)->create(array_merge(['status' => 'validated'], $attrs))->fresh(['items', 'locations']);
    }

    private function pool(array $query = [])
    {
        return $this->actingAs($this->planner)->getJson('/api/v1/plans/pool?'.http_build_query($query));
    }

    /** @return list<string> */
    private function codes($response): array
    {
        return collect($response->json('data'))->pluck('code')->sort()->values()->all();
    }

    public function test_each_filter(): void
    {
        $type = RequestType::firstOrCreate(['code' => 'XFER'], ['name' => 'Transfer', 'requires_business_ref' => false]);
        $dept = Department::firstOrCreate(['code' => 'OPS'], ['name' => 'Operations']);
        $surabaya = Location::factory()->create(['region' => 'Jawa Timur', 'name' => 'Gudang Rungkut']);

        $base = $this->order(['code' => 'DR-900001']);
        $byType = $this->order(['code' => 'DR-900002', 'request_type_id' => $type->id]);
        $byDept = $this->order(['code' => 'DR-900003', 'department_id' => $dept->id]);
        $urgent = $this->order(['code' => 'DR-900004', 'priority' => 'urgent', 'urgent_reason' => 'Pasien kritis']);
        $dated = $this->order(['code' => 'DR-900005', 'needed_by' => '2026-12-20 10:00:00']);
        $late = $this->order(['code' => 'DR-900006', 'needed_by' => '2026-12-30 10:00:00']);
        $gas = $this->order(['code' => 'DR-900007'], 'pressurized_gas');
        $erp = $this->order(['code' => 'DR-900008', 'source' => 'erp', 'entered_by' => null]);
        $region = $this->order(['code' => 'DR-900009']);
        $region->locations()->first()->update(['location_id' => $surabaya->id, 'location_name' => $surabaya->name]);
        $named = $this->order(['code' => 'DR-900010', 'business_ref_no' => 'SO-ZEBRA-77']);

        $this->assertSame(['DR-900002'], $this->codes($this->pool(['type' => 'XFER'])));
        $this->assertSame(['DR-900003'], $this->codes($this->pool(['department' => 'OPS'])));
        $this->assertSame(['DR-900003'], $this->codes($this->pool(['department' => $dept->id])));
        $this->assertSame(['DR-900004'], $this->codes($this->pool(['priority' => 'urgent'])));
        $this->assertSame(['DR-900005', 'DR-900006'], $this->codes($this->pool(['neededFrom' => '2026-12-15'])));
        $this->assertSame(['DR-900005'], $this->codes($this->pool(['neededFrom' => '2026-12-15', 'neededTo' => '2026-12-20'])));
        $this->assertSame(['DR-900007'], $this->codes($this->pool(['cargoClass' => 'pressurized_gas'])));
        $this->assertSame(['DR-900008'], $this->codes($this->pool(['source' => 'erp'])));
        $this->assertSame(['DR-900009'], $this->codes($this->pool(['region' => 'jawa timur'])));
        $this->assertSame(['DR-900009'], $this->codes($this->pool(['locationId' => $surabaya->id])));
        $this->assertSame(['DR-900009'], $this->codes($this->pool(['q' => 'rungkut']))); // location name via the stop
        $this->assertSame(['DR-900010'], $this->codes($this->pool(['q' => 'zebra'])));
        $this->assertSame(['DR-900001'], $this->codes($this->pool(['q' => 'DR-900001'])));

        $row = collect($this->pool(['priority' => 'urgent'])->json('data'))->first();
        $this->assertSame('Pasien kritis', $row['urgentReason']);
        $this->assertSame('manual', $row['source']);
    }

    public function test_filters_and(): void
    {
        $this->order(['code' => 'DR-910001', 'priority' => 'urgent', 'source' => 'manual']);
        $this->order(['code' => 'DR-910002', 'priority' => 'urgent', 'source' => 'erp', 'entered_by' => null]);
        $this->order(['code' => 'DR-910003', 'priority' => 'normal', 'source' => 'erp', 'entered_by' => null]);

        $this->assertSame(['DR-910002'], $this->codes($this->pool(['priority' => 'urgent', 'source' => 'erp'])));
        $this->assertSame([], $this->codes($this->pool(['priority' => 'urgent', 'source' => 'erp', 'q' => 'DR-910003'])));
        $this->assertSame(['DR-910001', 'DR-910002'], $this->codes($this->pool(['priority' => 'urgent'])));
    }

    public function test_remaining_qty_excludes_live_plans(): void
    {
        $request = $this->order(['code' => 'DR-920001'], 'pressurized_gas', 10);
        $item = $request->items->first();
        $plan = $this->plan($request, 4);

        $row = collect($this->pool()->json('data'))->firstWhere('code', 'DR-920001');
        $this->assertNotNull($row, 'partly planned request stays in the pool');
        $this->assertEquals(6, $row['items'][0]['remainingQty']);
        $this->assertTrue($row['items'][0]['isCylinder']);
        $this->assertSame($plan->code, $row['linkedPlan']['code']);

        // Pending and active plans hold the quantity too; a cancelled plan frees it.
        foreach (['pending_approval', 'active'] as $status) {
            $plan->forceFill(['status' => $status])->save();
            $this->assertEquals(6, collect($this->pool()->json('data'))->firstWhere('code', 'DR-920001')['items'][0]['remainingQty'], $status);
        }
        $plan->forceFill(['status' => 'cancelled'])->save();
        $this->assertEquals(10, collect($this->pool()->json('data'))->firstWhere('code', 'DR-920001')['items'][0]['remainingQty']);
        $this->assertNull(collect($this->pool()->json('data'))->firstWhere('code', 'DR-920001')['linkedPlan']);

        // Fully carried by a live plan: the request leaves the pool.
        $plan->forceFill(['status' => 'draft'])->save();
        $full = $this->order(['code' => 'DR-920002'], 'general', 5);
        $this->plan($full, 5);
        $this->assertNotContains('DR-920002', $this->codes($this->pool()));
        $this->assertSame($item->id, $row['items'][0]['id']);
    }

    public function test_it_tells_that_the_erp_received_or_cancelled_the_order(): void
    {
        $request = $this->order(['code' => 'DR-930001']);
        $notice = fn () => collect($this->pool()->assertOk()->json('data'))->firstWhere('code', 'DR-930001')['erpNotice'];
        $request->warnings()->create(['code' => 'ERP_ANOMALY', 'severity' => 'warning', 'status' => 'open', 'data' => [], 'raised_at' => now()]);
        $this->assertNull($notice(), 'only what makes the trip pointless');

        // Read by an Admin does not mean solved: the planner still sees it.
        $warning = $request->warnings()->create(['code' => 'ERP_PO_RECEIVED', 'severity' => 'warning', 'status' => 'acknowledged', 'data' => [], 'raised_at' => now()]);
        $this->assertSame('ERP_PO_RECEIVED', $notice());
        $warning->update(['status' => 'resolved']);
        $this->assertNull($notice());
    }

    public function test_meta_counts(): void
    {
        $this->order(['code' => 'DR-930001', 'priority' => 'urgent']);
        $this->order(['code' => 'DR-930002']);
        $this->order(['code' => 'DR-930003']);
        $this->order(['code' => 'DR-930004', 'status' => 'draft']); // not validated: never in the pool
        $this->plan($this->order(['code' => 'DR-930005'], 'general', 5), 5); // fully planned: not in the pool

        $this->pool()->assertOk()->assertJsonPath('meta.shown', 3)->assertJsonPath('meta.total', 3);
        $this->pool(['priority' => 'urgent'])->assertOk()->assertJsonPath('meta.shown', 1)->assertJsonPath('meta.total', 3)->assertJsonCount(1, 'data');
        $this->pool(['limit' => 2])->assertJsonPath('meta.shown', 3)->assertJsonCount(2, 'data');
        $this->pool(['source' => 'sms'])->assertStatus(422);
    }

    public function test_bad_enum_filters_are_422(): void
    {
        foreach (['priority' => 'asap', 'cargoClass' => 'plasma', 'type' => 'a b!', 'department' => "x'y"] as $k => $v) {
            $this->pool([$k => $v])->assertStatus(422);
        }
        $this->pool(['priority' => 'urgent,high', 'cargoClass' => 'general,fragile'])->assertOk();
    }

    public function test_only_plan_builders_read_the_pool(): void
    {
        $this->actingAs(User::where('email', 'distadmin@dms.local')->firstOrFail())->getJson('/api/v1/plans/pool')->assertForbidden();
        $this->actingAs(User::where('email', 'manager@dms.local')->firstOrFail())->getJson('/api/v1/plans/pool')->assertOk();
    }

    private function plan(DistributionRequest $request, float $qty): DistributionPlan
    {
        $id = $this->actingAs($this->planner)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $request->id, 'planned_qty' => [['request_item_id' => $request->items->first()->id, 'qty' => $qty]]]],
            'trips' => [[
                'vehicle_id' => Vehicle::factory()->gasCertified()->create()->id, 'trip_date' => '2026-12-10', 'shift' => 'pagi',
                'scheduled_depart_at' => '2026-12-10 07:00:00',
                'crew' => [['crew_member_id' => CrewMember::factory()->create()->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        return DistributionPlan::findOrFail($id);
    }
}
