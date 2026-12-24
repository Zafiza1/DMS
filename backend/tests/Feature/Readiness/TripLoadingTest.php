<?php

namespace Tests\Feature\Readiness;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpStock;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\ErpStockSource;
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
        $adapter = new class implements ErpSourceAdapter, ErpStockSource
        {
            public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
            {
                return new ErpPage([], $since, false);
            }

            public function ping(): void {}

            public function stock(string $itemCode, string $warehouseCode): ?ErpStock
            {
                return $itemCode === 'A1' && $warehouseCode === 'GUDANG 1' ? new ErpStock(65, 1, 64, 'PCS') : null;
            }
        };
        $this->mock(ErpAdapterResolver::class)->shouldReceive('make')->andReturn($adapter);
        $this->actingAs($this->distribution)->getJson($url)->assertOk()->assertJsonPath('data.lines.0.reason', 'NO_ITEM_CODE');

        RequestItem::query()->whereKey($this->itemId)->update(['item_code' => 'A1', 'uom' => 'pcs']);
        $this->getJson($url)->assertJsonPath('data.lines.0.reason', 'WAREHOUSE_NOT_LINKED');

        Location::query()->whereKey($this->trip->loading_location_id)->update(['erp_partner_code' => 'GUDANG 1']);
        $this->getJson($url)->assertJsonPath('data.lines.0.available', 64)->assertJsonPath('data.lines.0.sameUnit', true);
        $this->assertDatabaseCount('trip_loading_lines', 0);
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
