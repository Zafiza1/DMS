<?php

namespace Tests\Feature\Readiness;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpItemUnit;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\ErpStockSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Locations\Models\Location;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingLine;
use App\Domain\Readiness\Services\StartGate;
use App\Domain\Readiness\Services\TripLoadingService;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\ReadinessScenario;
use Tests\TestCase;

/** Loading of a trip: stock, loaded quantity, and buying a shortage first (owner decision 2026-12-24). */
class TripLoadingTest extends TestCase
{
    use ReadinessScenario, RefreshDatabase;

    private User $distribution;

    private Trip $trip;

    private string $itemId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        $this->distribution = $this->seededUser('distadmin@dms.local');
        $this->trip = $this->activeScenario('general')['trip'];
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->itemId = $this->trip->jobs()->firstOrFail()->shipment->planned_qty[0]['request_item_id'];
    }

    /** @param array<string, int|float|null> $figures */
    private function record(array $figures, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->distribution)->putJson("/api/v1/readiness/trips/{$this->trip->id}/loading", ['lines' => [['request_item_id' => $this->itemId] + $figures]]);
    }

    /** @return list<string> */
    private function reasons(): array
    {
        return app(StartGate::class)->evaluate($this->trip->fresh())->reasons;
    }

    private function buy(string $supplierId)
    {
        return $this->actingAs($this->distribution)->postJson("/api/v1/readiness/trips/{$this->trip->id}/loading/purchase", ['supplier_location_id' => $supplierId, 'request_item_ids' => [$this->itemId]]);
    }

    public function test_the_trip_waits_until_everything_is_loaded(): void
    {
        $this->assertContains('LOADING_INCOMPLETE', $this->reasons());

        $this->record(['available_qty' => 100])->assertOk()->assertJsonPath('data.lines.0.status', 'available')->assertJsonPath('data.lines.0.stockSource', 'manual');
        $this->record(['loaded_qty' => 60])->assertOk()->assertJsonPath('data.lines.0.status', 'available');
        $this->assertContains('LOADING_INCOMPLETE', $this->reasons(), 'no partial delivery');

        $this->record(['loaded_qty' => 100])->assertOk()->assertJsonPath('data.lines.0.status', 'loaded');
        $this->assertNotContains('LOADING_INCOMPLETE', $this->reasons());
        $this->assertDatabaseHas('audit_logs', ['action' => 'trip_loading.recorded', 'actor_user_id' => $this->distribution->id]);
    }

    public function test_erp_stock_is_shown_beside_the_lines_and_stores_nothing(): void
    {
        $url = "/api/v1/readiness/trips/{$this->trip->id}/loading/stock";
        $this->erpHolds(['GUDANG 1' => 64]);
        $this->actingAs($this->distribution)->getJson($url)->assertOk()->assertJsonPath('data.lines.0.reason', 'NO_ITEM_CODE');

        RequestItem::query()->whereKey($this->itemId)->update(['item_code' => 'A1', 'uom' => 'pcs']);
        $this->getJson($url)->assertJsonPath('data.lines.0.warehouses.0.reason', 'WAREHOUSE_NOT_LINKED');

        Location::query()->whereKey($this->trip->loading_location_id)->update(['erp_partner_code' => 'GUDANG 1']);
        $this->getJson($url)->assertJsonPath('data.lines.0.warehouses.0.available', 64)->assertJsonPath('data.lines.0.warehouses.0.sameUnit', true);
        $this->assertDatabaseCount('trip_loading_lines', 0);
    }

    /**
     * @param  list<ErpItemUnit>|null  $units
     * @return array<string, mixed>
     */
    private function stockFor(string $uom, ?array $units): array
    {
        Location::query()->whereKey($this->trip->loading_location_id)->update(['erp_partner_code' => 'GUDANG 1']);
        RequestItem::query()->whereKey($this->itemId)->update(['item_code' => 'A1', 'uom' => $uom]);
        $this->erpHolds(['GUDANG 1' => 64], $units);

        return $this->actingAs($this->distribution)->getJson("/api/v1/readiness/trips/{$this->trip->id}/loading/stock")->assertOk()->json('data.lines.0.warehouses.0');
    }

    public function test_erp_stock_in_another_unit_is_converted_with_the_units_of_the_erp(): void
    {
        $units = [new ErpItemUnit('BOX', 12, 'PCS'), new ErpItemUnit('GROSS', 144, 'PCS')];
        $stock = $this->stockFor('box', $units);
        $this->assertSame([false, false], [$stock['sameUnit'], $stock['unitsFailed']]);
        $this->assertEquals(64, $stock['available'], 'the figure of the ERP stays as it is');
        $this->assertEquals(5.333, $stock['converted']['available'], 'rounded down: never more than there is');
        $this->assertEqualsWithDelta(1 / 12, $stock['converted']['factor'], 0.000001);

        $this->assertEquals(128, $this->stockFor('LBR', [new ErpItemUnit('PCS', 2, 'LBR')])['converted']['available']);
    }

    public function test_a_unit_the_erp_does_not_know_is_not_converted(): void
    {
        foreach ([[], [new ErpItemUnit('BOX', 12, 'PCS')], [new ErpItemUnit('ROLL', 5, 'M')], [new ErpItemUnit('ROLL', 5, 'M'), new ErpItemUnit('BOX', 12, 'PCS')]] as $units) {
            $stock = $this->stockFor('ROLL', $units);
            $this->assertNull($stock['converted']);
            $this->assertFalse($stock['unitsFailed']);
        }
    }

    public function test_the_stock_is_still_shown_when_the_units_cannot_be_read(): void
    {
        $stock = $this->stockFor('BOX', null);
        $this->assertEquals(64, $stock['available']);
        $this->assertSame([null, true], [$stock['converted'], $stock['unitsFailed']]);

        $this->assertFalse($this->stockFor('PCS', null)['unitsFailed'], 'the same unit: nothing to ask');
    }

    public function test_erp_stock_is_read_in_every_warehouse_the_goods_may_leave_from(): void
    {
        $third = $this->pickupAt('GUDANG 3');
        Location::query()->whereKey($this->trip->loading_location_id)->update(['erp_partner_code' => 'GUDANG 1']);
        RequestItem::query()->whereKey($this->itemId)->update(['item_code' => 'A1', 'uom' => 'pcs']);
        $this->erpHolds(['GUDANG 3' => 120]);

        $warehouses = $this->actingAs($this->distribution)->getJson("/api/v1/readiness/trips/{$this->trip->id}/loading/stock")->assertOk()->json('data.lines.0.warehouses');

        $this->assertSame([$this->trip->loading_location_id, $third->id], array_column($warehouses, 'warehouseId'));
        $this->assertSame(['NOT_IN_ERP', null], array_column($warehouses, 'reason'));
        $this->assertEquals(120, $warehouses[1]['available']);
    }

    public function test_a_request_shows_its_stock_before_it_is_on_a_trip(): void
    {
        $item = RequestItem::query()->findOrFail($this->itemId);
        $item->forceFill(['item_code' => 'A1', 'uom' => 'pcs'])->save();
        $url = "/api/v1/plans/stock/{$item->distribution_request_id}";
        $planner = $this->user(Role::MANAGER);
        $this->erpHolds(['GUDANG 3' => 60, 'GUDANG 5' => 40]);
        $this->actingAs($planner)->getJson($url)->assertOk()->assertJsonPath('data.status', null); // names no warehouse

        $this->pickupAt('GUDANG 3');
        $this->getJson($url)->assertJsonPath('data.status', 'short')->assertJsonPath('data.lines.0.available', 60);
        $this->pickupAt('GUDANG 5');
        $this->getJson($url)->assertJsonPath('data.status', 'enough')->assertJsonPath('data.lines.0.available', 100);
        $this->assertSame(0, TripLoadingLine::count());

        Cache::flush();
        $this->erpHolds(['GUDANG 3' => 60, 'GUDANG 5' => 40], reserved: 10);
        $this->getJson($url)->assertJsonPath('data.status', 'reserved')->assertJsonPath('data.lines.0.onHand', 100);
        $item->forceFill(['item_code' => null])->save();
        $this->getJson($url)->assertJsonPath('data.status', 'unknown');
    }

    public function test_a_line_is_recorded_for_the_warehouse_it_leaves_from(): void
    {
        $third = $this->pickupAt('GUDANG 3');
        $this->actingAs($this->distribution)->getJson("/api/v1/readiness/trips/{$this->trip->id}/loading")
            ->assertJsonPath('data.lines.0.warehouseId', $this->trip->loading_location_id)->assertJsonPath('data.lines.0.warehouses.1.id', $third->id);

        $this->record(['location_id' => $third->id, 'available_qty' => 30])->assertOk()
            ->assertJsonPath('data.lines.0.warehouseId', $third->id)->assertJsonPath('data.lines.0.status', 'short');
        // Later figures without a warehouse keep the chosen one, and a shortage is bought for that warehouse.
        $this->record(['available_qty' => 40])->assertOk()->assertJsonPath('data.lines.0.warehouseId', $third->id);
        $id = $this->buy(Location::factory()->create(['type' => 'supplier'])->id)->assertCreated()->json('data.requestId');
        $this->assertSame($third->id, DistributionRequest::findOrFail($id)->locations()->where('role', 'delivery')->sole()->location_id);
    }

    public function test_changing_the_warehouse_of_a_line_drops_the_figures_of_the_old_one(): void
    {
        $third = $this->pickupAt('GUDANG 3');
        $this->record(['available_qty' => 100, 'loaded_qty' => 100])->assertJsonPath('data.lines.0.status', 'loaded');

        $this->record(['location_id' => $third->id])->assertOk()->assertJsonPath('data.lines.0.warehouseId', $third->id)
            ->assertJsonPath('data.lines.0.status', 'unchecked')->assertJsonPath('data.lines.0.loadedQty', null);
        $this->assertSame(1, TripLoadingLine::count());
    }

    public function test_a_warehouse_that_is_not_on_the_trip_or_the_request_is_refused(): void
    {
        $this->record(['location_id' => Location::factory()->warehouse()->create()->id, 'available_qty' => 100])
            ->assertUnprocessable();
        $this->assertSame(0, TripLoadingLine::count());
    }

    private function pickupAt(string $erpCode): Location
    {
        $warehouse = Location::factory()->warehouse()->erpMapped($erpCode)->create();
        $request = RequestItem::query()->findOrFail($this->itemId)->request;
        $request->locations()->create(['seq' => (int) $request->locations()->max('seq') + 1, 'role' => 'pickup', 'location_id' => $warehouse->id, 'location_name' => $warehouse->name, 'address' => $warehouse->address]);

        return $warehouse;
    }

    /**
     * @param  array<string, float>  $stock  available quantity of every item by ERP warehouse code
     * @param  list<ErpItemUnit>|null  $units  null: the ERP refuses to tell
     */
    private function erpHolds(array $stock, ?array $units = [], float $reserved = 0): void
    {
        $adapter = new class($stock, $units, $reserved) implements ErpSourceAdapter, ErpStockSource
        {
            /**
             * @param  array<string, float>  $stock
             * @param  list<ErpItemUnit>|null  $units
             */
            public function __construct(private readonly array $stock, private readonly ?array $units, private readonly float $reserved) {}

            public function itemUnits(string $itemCode): array
            {
                return $this->units ?? throw ErpAdapterException::because(ErpAdapterException::AUTH_FAILED);
            }

            public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
            {
                return new ErpPage([], $since, false);
            }

            public function ping(): void {}

            public function stock(string $itemCode, string $warehouseCode): ?ErpStock
            {
                return isset($this->stock[$warehouseCode]) ? new ErpStock($this->stock[$warehouseCode], $this->reserved, $this->stock[$warehouseCode] - $this->reserved, 'PCS') : null;
            }
        };
        $this->mock(ErpAdapterResolver::class)->shouldReceive('make')->andReturn($adapter);
    }

    public function test_goods_that_do_not_leave_a_warehouse_need_no_loading(): void
    {
        $this->trip->update(['loading_location_id' => null]);
        $this->assertNotContains('LOADING_INCOMPLETE', $this->reasons());
    }

    public function test_loaded_never_exceeds_stock_or_plan(): void
    {
        $this->record(['loaded_qty' => 10])->assertUnprocessable();
        $this->record(['available_qty' => 40, 'loaded_qty' => 41])->assertUnprocessable();
        $this->record(['available_qty' => 500, 'loaded_qty' => 101])->assertUnprocessable();
        $this->assertSame(0, TripLoadingLine::count());
    }

    public function test_a_shortage_is_bought_from_a_supplier_first(): void
    {
        $supplier = Location::factory()->create(['type' => 'supplier']);
        $this->buy($supplier->id)->assertUnprocessable(); // stock not checked yet
        $this->record(['available_qty' => 30])->assertOk()->assertJsonPath('data.lines.0.status', 'short');

        $this->buy($this->trip->fresh()->loading_location_id)->assertUnprocessable(); // not a supplier
        $id = $this->buy($supplier->id)->assertCreated()->json('data.requestId');

        $purchase = DistributionRequest::with(['items', 'locations', 'requestType'])->findOrFail($id);
        $this->assertSame(['PUP', 'draft'], [$purchase->requestType->code, $purchase->status->value]);
        $this->assertEqualsWithDelta(70, (float) $purchase->items->sole()->qty, 0.001);
        $this->assertSame('inbound', $purchase->items->sole()->direction);
        $this->assertSame([$supplier->id, $this->trip->fresh()->loading_location_id], $purchase->locations->sortBy('seq')->pluck('location_id')->all());

        $this->record(['available_qty' => 30])->assertJsonPath('data.lines.0.status', 'purchasing')->assertJsonPath('data.lines.0.purchase.code', $purchase->code);
        $this->buy($supplier->id)->assertUnprocessable(); // already being bought

        $this->record(['available_qty' => 100, 'loaded_qty' => 100])->assertJsonPath('data.lines.0.status', 'loaded');
    }

    public function test_a_cancelled_purchase_can_be_raised_again(): void
    {
        $supplier = Location::factory()->create(['type' => 'supplier']);
        $this->record(['available_qty' => 30]);
        $id = $this->buy($supplier->id)->assertCreated()->json('data.requestId');
        DistributionRequest::findOrFail($id)->forceFill(['status' => 'cancelled'])->save();

        $this->buy($supplier->id)->assertCreated();
    }

    public function test_only_the_loading_permission_may_record(): void
    {
        $this->record(['available_qty' => 100], $this->seededUser('supervisor@dms.local'))->assertForbidden();
        $this->actingAs($this->seededUser('supervisor@dms.local'))->getJson("/api/v1/readiness/trips/{$this->trip->id}/loading")->assertOk();
    }

    public function test_a_known_shortage_stops_the_approval_and_loading_waits_for_it(): void
    {
        $plan = DistributionPlan::findOrFail($this->trip->plan_id);
        $plan->forceFill(['status' => 'pending_approval'])->save();
        DistributionRequest::query()->update(['status' => 'validated']);
        $this->record(['available_qty' => 100, 'loaded_qty' => 100])->assertConflict()->assertJsonPath('error.code', 'PLAN_STATE_INVALID');

        app(TripLoadingService::class)->assertNoKnownShortage($plan); // not checked yet: allowed
        $this->record(['available_qty' => 30])->assertOk();
        $this->actingAs($this->user(Role::MANAGER))->postJson("/api/v1/plans/{$plan->id}/approve", $this->reviewedToken($plan->id))
            ->assertConflict()->assertJsonPath('error.code', 'STOCK_SHORT');
        $this->assertSame('pending_approval', $plan->fresh()->status->value);
    }

    public function test_another_warehouse_needs_a_new_check_and_a_departed_trip_is_closed(): void
    {
        $this->record(['available_qty' => 100, 'loaded_qty' => 100]);
        $this->trip->update(['loading_location_id' => Location::factory()->warehouse()->create()->id]);
        $this->assertContains('LOADING_INCOMPLETE', $this->reasons());
        $this->record(['available_qty' => 80])->assertOk()->assertJsonPath('data.lines.0.status', 'short');

        $this->trip->forceFill(['actual_depart_at' => now()])->save();
        $this->record(['available_qty' => 100])->assertConflict();
    }
}
