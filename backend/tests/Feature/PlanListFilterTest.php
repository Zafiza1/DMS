<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** T-068: GET /plans filters (FR-012b). */
class PlanListFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $supervisor;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->supervisor = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
    }

    private function plan(User $builder, string $date, ?Vehicle $vehicle = null, ?CrewMember $driver = null, array $request = []): DistributionPlan
    {
        $order = DistributionRequest::factory()->withCargo(5, 'general', 100)->create(array_merge(['status' => 'validated'], $request))->fresh(['items']);
        $id = $this->actingAs($builder)->postJson('/api/v1/plans', [
            'shipments' => [['key' => 's1', 'distribution_request_id' => $order->id, 'planned_qty' => [['request_item_id' => $order->items->first()->id, 'qty' => 5]]]],
            'trips' => [[
                'vehicle_id' => ($vehicle ?? Vehicle::factory()->create())->id, 'trip_date' => $date, 'shift' => 'pagi',
                'scheduled_depart_at' => "{$date} 07:00:00",
                'crew' => [['crew_member_id' => ($driver ?? CrewMember::factory()->create())->id, 'role' => 'driver']],
                'shipment_keys' => ['s1'], 'stops' => [['role' => 'depot', 'label' => 'Gudang']],
            ]],
        ])->assertCreated()->json('data.id');

        return DistributionPlan::findOrFail($id);
    }

    /** @return list<string> */
    private function codes(array $query): array
    {
        $r = $this->actingAs($this->supervisor)->getJson('/api/v1/plans?'.http_build_query($query))->assertOk();

        return collect($r->json('data'))->pluck('code')->sort()->values()->all();
    }

    public function test_each_filter_and_their_combination(): void
    {
        $truck = Vehicle::factory()->create();
        $driver = CrewMember::factory()->create();
        $a = $this->plan($this->supervisor, '2026-12-10', $truck, $driver, ['code' => 'DR-940001', 'business_ref_no' => 'SO-ALPHA-1']);
        $b = $this->plan($this->manager, '2026-12-20');
        $c = $this->plan($this->supervisor, '2026-12-25');
        $c->forceFill(['status' => 'cancelled'])->save();

        $all = collect([$a, $b, $c])->pluck('code')->sort()->values()->all();
        $this->assertSame($all, $this->codes([]));
        $this->assertSame([$c->code], $this->codes(['status' => 'cancelled']));
        $this->assertSame(collect([$a, $b])->pluck('code')->sort()->values()->all(), $this->codes(['status' => 'draft,pending_approval']));
        $this->assertSame([$b->code, $c->code], collect($this->codes(['dateFrom' => '2026-12-15']))->sort()->values()->all());
        $this->assertSame([$b->code], $this->codes(['dateFrom' => '2026-12-15', 'dateTo' => '2026-12-22']));
        $this->assertSame([$a->code], $this->codes(['vehicleId' => $truck->id]));
        $this->assertSame([$a->code], $this->codes(['driverId' => $driver->id]));
        $this->assertSame([$b->code], $this->codes(['builderId' => $this->manager->id]));
        $this->assertSame([$a->code], $this->codes(['q' => 'DR-940001']));
        $this->assertSame([$a->code], $this->codes(['q' => 'alpha']));
        $this->assertSame([$b->code], $this->codes(['q' => strtolower($b->code)]));
        $this->assertSame([$c->code], $this->codes(['builderId' => $this->supervisor->id, 'status' => 'cancelled', 'dateFrom' => '2026-12-24']));
        $this->assertSame([], $this->codes(['builderId' => $this->manager->id, 'vehicleId' => $truck->id]));
    }

    public function test_date_range_applies_to_one_trip(): void
    {
        $plan = $this->plan($this->supervisor, '2026-12-10');
        $second = $plan->trips()->first()->replicate(['id', 'code']);
        $second->code = 'TRIP-X2';
        $second->trip_date = '2026-12-25';
        $second->save();

        // trips on 10 and 25 Dec: no single trip falls in 12..20 Dec
        $this->assertSame([], $this->codes(['dateFrom' => '2026-12-12', 'dateTo' => '2026-12-20']));
        $this->assertSame([$plan->code], $this->codes(['dateFrom' => '2026-12-24', 'dateTo' => '2026-12-26']));
    }

    public function test_bad_filters_are_422(): void
    {
        foreach (['status' => 'nonsense', 'dateFrom' => 'tomorrow', 'vehicleId' => 'not-a-uuid', 'driverId' => 'x', 'builderId' => '1'] as $key => $value) {
            $this->actingAs($this->supervisor)->getJson('/api/v1/plans?'.http_build_query([$key => $value]))->assertStatus(422);
        }
    }
}
