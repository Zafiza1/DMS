<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Erp\Sync\ErpMasterSync;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** STOCKWISE sales orders into requests, with faked HTTP in the shape of the real API. */
class StockwiseOrdersTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
        config(['erp.driver' => 'http', 'erp.orders_from_date' => '2026-12-10', 'erp.allowed_hosts' => ['erp.example.test']]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        ErpConnection::query()->firstOrFail()->forceFill(['base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'secret' => 'test-key-123'])->save();
        Location::factory()->erpMapped('PT PELANGGAN')->create(['name' => 'Pabrik Pelanggan', 'address' => 'Jl. Contoh 1']);
    }

    /** @param array<string, mixed> $over */
    private function order(string $number, string $status, string $updatedAt, array $over = []): array
    {
        return $over + [
            'number' => $number, 'date' => '2026-12-11', 'status' => $status, 'customer' => 'PT PELANGGAN', 'customer_po' => 'PO-77', 'delivery_method' => 'DELIVERY', 'delivery_date' => '2026-12-20',
            'delivery_address' => 'Jl. Contoh 1', 'subtotal' => 1.5, 'tax' => 0.1, 'total' => 1.6, 'updated_at' => $updatedAt,
            'items' => [['line' => 1, 'item_code' => 'SSP.0001', 'description' => 'Selang', 'qty' => 2, 'unit' => 'PCS', 'price' => 1, 'discount_percent' => 0, 'total' => 2.0]],
        ];
    }

    /** @param list<array<string, mixed>> $orders */
    private function serve(array $orders): void
    {
        Http::swap(new Factory);
        Http::fake(fn () => Http::response(['data' => $orders, 'meta' => ['page' => 1, 'per_page' => 100, 'total' => count($orders), 'last_page' => 1]]));
    }

    private function syncNow(): string
    {
        return $this->sync(app(ErpAdapterResolver::class)->make('ERP-A'))->status;
    }

    public function test_confirmed_orders_become_requests_oldest_first_and_only_once(): void
    {
        $orders = [
            $this->order('SO/XII/26/003', 'CONFIRMED', '2026-12-14T09:00:00+00:00'),
            $this->order('SO/XII/26/002', 'DRAFT', '2026-12-13T09:00:00+00:00'),
            $this->order('SO/XII/26/001', 'CONFIRMED', '2026-12-12T09:00:00+00:00'),
        ];
        $this->serve($orders);

        $this->assertSame('succeeded', $this->syncNow());
        $requests = DistributionRequest::query()->where('source', 'erp')->orderBy('code')->get();
        $this->assertSame(['SO/XII/26/001', 'SO/XII/26/003'], $requests->pluck('business_ref_no')->all(), 'a draft order is not taken');
        $first = $requests[0];
        $this->assertSame('SSP.0001', $first->items()->firstOrFail()->item_code);
        $this->assertSame('Pabrik Pelanggan', $first->locations()->where('role', 'delivery')->firstOrFail()->location_name);
        $this->assertStringContainsString('PO customer: PO-77', $first->description);
        $this->assertSame('2026-12-20 10:00', $first->needed_by->utc()->format('Y-m-d H:i'));

        $this->serve($orders);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame(2, DistributionRequest::query()->where('source', 'erp')->count());
        Http::assertSent(fn (Request $r) => str_contains(urldecode($r->url()), 'updated_since=2026-12-14T08:55:00Z'));
    }

    public function test_the_warehouse_that_prepares_the_goods_becomes_the_pickup_stop(): void
    {
        $warehouse = Location::factory()->warehouse()->erpMapped('GUDANG 1')->create(['name' => 'Gudang Satu']);
        $pickup = fn (string $code): array => ['delivery_order' => 'NPBG/1', 'status' => 'PREPARED', 'warehouse_code' => $code];
        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['pickups' => []])]);
        $this->syncNow();
        $request = DistributionRequest::query()->where('source', 'erp')->sole();
        $origin = fn (): ?string => $request->locations()->where('role', 'pickup')->firstOrFail()->location_id;
        $this->assertSame($this->home->id, $origin(), 'no warehouse named yet: the configured one');

        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T10:00:00+00:00', ['pickups' => [$pickup('GUDANG 1'), $pickup('GUDANG 1')]])]);
        $this->syncNow();
        $this->assertSame($warehouse->id, $origin());

        // Partly handed over: only the change time moves. The validated request must not be flagged as revised.
        $request->refresh()->forceFill(['status' => 'validated'])->save();
        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T11:00:00+00:00', ['pickups' => [['status' => 'HANDED_OVER'] + $pickup('GUDANG 1'), $pickup('GUDANG 1')]])]);
        $this->syncNow();
        $this->assertDatabaseMissing('request_warnings', ['code' => 'ERP_REVISION_AFTER_VALIDATION']);

        $changed = $this->order('SO/1', 'CONFIRMED', '2026-12-12T11:30:00+00:00', ['pickups' => [$pickup('GUDANG 1')]]);
        $changed['items'][0]['qty'] = 5;
        $this->serve([$changed]);
        $this->syncNow();
        $this->assertDatabaseHas('request_warnings', ['code' => 'ERP_REVISION_AFTER_VALIDATION']);
    }

    public function test_only_new_sales_orders_are_taken(): void
    {
        $left = fn (string ...$statuses): array => ['pickups' => array_map(fn (string $s): array => ['status' => $s, 'warehouse_code' => 'GUDANG 1'], $statuses)];
        $orders = [
            $this->order('SO/4', 'CONFIRMED', '2026-12-14T09:00:00+00:00', $left('HANDED_OVER', 'PREPARED')),
            $this->order('SO/3', 'CONFIRMED', '2026-12-13T09:00:00+00:00', $left('HANDED_OVER', 'HANDED_OVER')),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['date' => '2026-12-10']),
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00', ['date' => '2026-12-09']),
        ];
        config(['erp.orders_from_date' => null]);
        $this->serve($orders);
        $this->assertSame('succeeded', $this->syncNow());
        Http::assertNothingSent();
        $this->assertSame(0, DistributionRequest::query()->where('source', 'erp')->count(), 'no go-live date, no orders');

        config(['erp.orders_from_date' => '2026-12-10']);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame(['SO/2', 'SO/4'], DistributionRequest::query()->where('source', 'erp')->orderBy('business_ref_no')->pluck('business_ref_no')->all());
    }

    public function test_goods_from_several_warehouses_get_a_pickup_stop_each(): void
    {
        $one = Location::factory()->warehouse()->erpMapped('GUDANG 1')->create(['name' => 'Gudang Satu']);
        $three = Location::factory()->warehouse()->erpMapped('GUDANG 3')->create(['name' => 'Gudang Tiga']);
        $from = fn (string ...$codes): array => ['pickups' => array_map(fn (string $c): array => ['status' => 'PREPARED', 'warehouse_code' => $c], $codes)];
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00', $from('GUDANG 1', 'GUDANG 3', 'GUDANG 1')),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00', $from('GUDANG 1', 'GUDANG 5')),
        ]);
        $this->syncNow();
        $stops = fn (string $number) => DistributionRequest::query()->where('business_ref_no', $number)->sole()->locations()->orderBy('seq')->get();

        $this->assertSame([[$one->id, 'pickup'], [$three->id, 'pickup']], $stops('SO/1')->take(2)->map(fn ($s) => [$s->location_id, $s->role])->all());
        $this->assertSame('delivery', $stops('SO/1')->last()->role);
        $this->assertCount(3, $stops('SO/1'));

        // Not linked: an open stop, never the configured warehouse in its place. The request itself is complete.
        $this->assertSame(['Gudang Satu', 'GUDANG 5'], $stops('SO/2')->take(2)->pluck('location_name')->all());
        $this->assertNull($stops('SO/2')[1]->location_id);
        $this->assertSame('in_review', DistributionRequest::query()->where('business_ref_no', 'SO/2')->sole()->status->value);
    }

    public function test_the_requester_is_the_erp_account_that_made_the_order(): void
    {
        $old = $this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00');
        $this->serve([$old, $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['created_by' => ' Rina Sales '])]);
        $this->syncNow();
        $requester = fn (string $number): string => DistributionRequest::query()->where('business_ref_no', $number)->sole()->requester_name;
        $this->assertSame(['ERP', 'Rina Sales'], [$requester('SO/1'), $requester('SO/2')]);

        // A request made before the name was read gets it with the next pull of master data; a name somebody typed stays.
        DistributionRequest::query()->where('business_ref_no', 'SO/2')->update(['requester_name' => 'Pak Budi']);
        $this->serve([['created_by' => 'Rina Sales'] + $old, $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['created_by' => 'Rina Sales'])]);
        app(ErpMasterSync::class)->run(null);
        $this->assertSame(['Rina Sales', 'Pak Budi'], [$requester('SO/1'), $requester('SO/2')]);
    }

    public function test_only_orders_the_company_delivers_itself_are_taken(): void
    {
        $orders = [];
        foreach (['DELIVERY', 'PICKUP', 'COURIER', null] as $i => $method) {
            $orders[] = $this->order("SO/{$i}", 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['delivery_method' => $method]);
        }
        $this->serve($orders);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame('SO/0', DistributionRequest::query()->where('source', 'erp')->sole()->business_ref_no);
    }

    public function test_orders_without_a_delivery_method_field_fail_the_run(): void
    {
        $order = $this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00');
        unset($order['delivery_method']);
        $this->serve([$order]);
        $this->assertSame('failed', $this->syncNow());
        $this->assertSame(0, DistributionRequest::query()->where('source', 'erp')->count());
    }

    public function test_an_unknown_customer_or_address_is_copied_from_the_erp(): void
    {
        $orders = [
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00', ['customer' => 'PT BARU', 'delivery_address' => 'Jl. Pabrik 9']),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['customer' => 'PT BARU', 'delivery_address' => 'jl pabrik 9']),
            $this->order('SO/3', 'CONFIRMED', '2026-12-12T10:00:00+00:00', ['customer' => 'PT BARU', 'delivery_address' => 'Jl. Proyek 3']),
        ];
        $lists = [
            '/customers' => [['id' => 1, 'name' => 'PT BARU', 'address' => 'Jl. Kantor', 'phone' => '021-1', 'email' => null, 'is_active' => true], ['id' => 2, 'name' => 'PT LAIN', 'address' => 'x', 'is_active' => true]],
            '/customer-addresses' => [['id' => 7, 'customer_id' => 1, 'name' => 'Pabrik', 'address' => 'Jl. Pabrik 9', 'contact_person' => 'Budi Contoh', 'phone' => '0812', 'is_active' => true]],
            '/sales-orders' => $orders,
        ];
        Http::swap(new Factory);
        Http::fake(fn (Request $r) => Http::response(['data' => $lists[preg_replace('#^.*/api/v1(/[a-z-]+).*$#', '$1', $r->url())] ?? [], 'meta' => ['last_page' => 1]]));

        $this->assertSame('succeeded', $this->syncNow());
        $stop = fn (string $no) => DistributionRequest::query()->where('business_ref_no', $no)->sole()->locations()->where('role', 'delivery')->firstOrFail();
        $places = Location::query()->where('erp_partner_code', 'like', 'PT BARU%')->orderBy('name')->get();

        $this->assertSame(['PT BARU - Jl. Proyek 3', 'PT BARU - Pabrik'], $places->pluck('name')->all(), 'only what the orders use');
        $this->assertSame(['Budi Contoh', '0812'], [$places[1]->contact_name, $places[1]->contact_phone]);
        $this->assertSame([$places[1]->id, $places[1]->id, $places[0]->id], [$stop('SO/1')->location_id, $stop('SO/2')->location_id, $stop('SO/3')->location_id]);
        $this->assertSame(['PT BARU'], Customer::query()->pluck('name')->all());
        Http::assertNotSent(fn (Request $r) => $r->method() !== 'GET');

        $this->syncNow();
        $this->assertSame(2, Location::query()->where('erp_partner_code', 'like', 'PT BARU%')->count());
    }

    public function test_orders_still_come_in_when_the_customer_list_is_refused(): void
    {
        $orders = [$this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00', ['customer' => 'PT BARU', 'delivery_address' => 'Jl. Pabrik 9'])];
        Http::swap(new Factory);
        Http::fake(fn (Request $r) => str_contains($r->url(), '/customer') ? Http::response([], 403)
            : Http::response(['data' => str_contains($r->url(), '/sales-orders') ? $orders : [], 'meta' => ['last_page' => 1]]));

        $this->assertSame('succeeded', $this->syncNow());
        $this->assertDatabaseHas('locations', ['name' => 'PT BARU', 'address' => 'Jl. Pabrik 9', 'type' => 'customer']);
    }

    public function test_a_cancelled_order_warns_on_its_request(): void
    {
        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00')]);
        $this->syncNow();
        $this->serve([$this->order('SO/1', 'CANCELLED', '2026-12-13T09:00:00+00:00')]);
        $this->syncNow();
        $this->assertDatabaseHas('request_warnings', ['code' => 'ERP_DOCUMENT_CANCELLED']);
    }

    public function test_purchase_orders_are_not_read_until_switched_on(): void
    {
        $this->assertFalse(config('erp.purchase_orders'), 'off unless the server says otherwise');
        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00')]);
        $this->assertSame('succeeded', $this->syncNow());
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/purchase-orders'));
        $this->assertSame('SO/1', DistributionRequest::query()->where('source', 'erp')->sole()->business_ref_no);
    }

    public function test_only_sent_purchase_orders_from_go_live_become_pickups(): void
    {
        config(['erp.purchase_orders' => true]);
        $vendor = fn (string $number, string $status, string $date): array => ['date' => $date, 'vendor' => 'CV PEMASOK', 'expected_date' => '2026-12-18'] + $this->order($number, $status, '2026-12-14T09:00:00+00:00');
        $purchases = [$vendor('PO/3', 'SENT', '2026-12-13'), $vendor('PO/2', 'RECEIVED', '2026-12-13'), $vendor('PO/1', 'SENT', '2026-12-09')];
        Location::factory()->erpMapped('CV PEMASOK')->create(['name' => 'Gudang Pemasok']);
        Http::fake(fn (Request $r) => Http::response(['data' => str_contains($r->url(), '/purchase-orders') ? $purchases : [], 'meta' => ['last_page' => 1]]));

        $this->assertSame('succeeded', $this->syncNow());
        $request = DistributionRequest::query()->where('source', 'erp')->sole();
        $this->assertSame(['PO/3', 'PUP'], [$request->business_ref_no, $request->requestType->code]);
        $this->assertSame('inbound', $request->items()->sole()->direction);
        $this->assertSame('Gudang Pemasok', $request->locations()->where('role', 'pickup')->firstOrFail()->location_name);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/purchase-orders') && str_contains($r->url(), 'date_from=2026-12-10'));
    }

    /** @param array<string, mixed> $over */
    private function servePurchase(string $status, string $updatedAt, int $received, array $over = []): void
    {
        config(['erp.purchase_orders' => true]);
        $lines = [
            ['line' => 1, 'item_code' => 'AUT.0088', 'description' => 'Ban dalam', 'qty' => 5, 'unit' => 'PCS', 'qty_received' => $received],
            ['line' => 2, 'item_code' => 'SSP.0001', 'description' => 'Selang', 'qty' => 2, 'unit' => 'PCS', 'qty_received' => $received === 0 ? 0 : 2],
        ];
        $order = $over + ['vendor' => 'CV PEMASOK', 'expected_date' => '2026-12-18', 'items' => $lines] + $this->order('PO/1', $status, $updatedAt);
        Http::swap(new Factory);
        Http::fake(fn (Request $r) => Http::response(['data' => str_contains($r->url(), '/purchase-orders') ? [$order] : [], 'meta' => ['last_page' => 1]]));
        $this->assertSame('succeeded', $this->syncNow());
    }

    /** @return array<string, string> status by code */
    private function receiptWarnings(DistributionRequest $request): array
    {
        return $request->warnings()->where('code', 'like', 'ERP_PO_%')->orderBy('code')->pluck('status', 'code')->all();
    }

    private function sentPurchase(): DistributionRequest
    {
        Location::factory()->erpMapped('CV PEMASOK')->create(['name' => 'Gudang Pemasok']);
        $this->servePurchase('SENT', '2026-12-14T09:00:00+00:00', 0);

        return DistributionRequest::query()->where('source', 'erp')->sole();
    }

    public function test_goods_received_in_the_erp_warn_on_the_pickup_request(): void
    {
        $request = $this->sentPurchase();
        $status = $request->status;

        $this->servePurchase('PARTIAL_RECEIVED', '2026-12-15T09:00:00+00:00', 3);
        $this->assertSame(['ERP_PO_PARTLY_RECEIVED' => 'open'], $this->receiptWarnings($request));
        $this->assertSame(['Ban dalam 2 PCS'], $request->warnings()->where('code', 'ERP_PO_PARTLY_RECEIVED')->sole()->data['fields']);

        $this->servePurchase('RECEIVED', '2026-12-15T10:00:00+00:00', 5);
        $this->assertSame(['ERP_PO_PARTLY_RECEIVED' => 'resolved', 'ERP_PO_RECEIVED' => 'open'], $this->receiptWarnings($request));
        $this->assertSame($status, $request->fresh()->status, 'a person decides what happens to the request');
        $this->assertEqualsWithDelta(5, (float) $request->items()->where('item_code', 'AUT.0088')->sole()->qty, 0.001);
    }

    public function test_a_dismissed_receipt_warning_stays_dismissed_until_the_order_changes(): void
    {
        $request = $this->sentPurchase();
        $this->servePurchase('RECEIVED', '2026-12-15T09:00:00+00:00', 5);
        $request->warnings()->where('code', 'ERP_PO_RECEIVED')->update(['status' => 'acknowledged']);
        $this->servePurchase('RECEIVED', '2026-12-15T09:00:00+00:00', 5);
        $this->assertSame(['ERP_PO_RECEIVED' => 'acknowledged'], $this->receiptWarnings($request));
    }

    public function test_a_receipt_that_is_taken_back_closes_the_warning(): void
    {
        $request = $this->sentPurchase();
        $this->servePurchase('RECEIVED', '2026-12-15T09:00:00+00:00', 5);
        $this->servePurchase('SENT', '2026-12-15T10:00:00+00:00', 0);
        $this->assertSame(['ERP_PO_RECEIVED' => 'resolved'], $this->receiptWarnings($request));
    }

    public function test_an_order_closed_in_the_erp_warns_too(): void
    {
        $request = $this->sentPurchase();
        $this->servePurchase('CLOSED', '2026-12-15T09:00:00+00:00', 0);
        $this->assertSame(['ERP_PO_CLOSED' => 'open'], $this->receiptWarnings($request));
    }

    public function test_the_receipt_of_goods_a_truck_already_collected_is_expected(): void
    {
        $request = $this->sentPurchase();
        $request->forceFill(['status' => 'in_progress'])->save();
        $this->servePurchase('RECEIVED', '2026-12-15T09:00:00+00:00', 5);
        $this->assertSame([], $this->receiptWarnings($request));
    }

    public function test_an_order_received_before_dms_saw_it_is_not_taken(): void
    {
        $this->servePurchase('PARTIAL_RECEIVED', '2026-12-15T09:00:00+00:00', 3);
        $this->assertSame(0, DistributionRequest::query()->where('source', 'erp')->count());
    }

    public function test_stock_is_read_for_the_exact_item_and_warehouse(): void
    {
        $row = ['id' => 'x', 'item_code' => 'SSP.0001', 'item_name' => 'Selang', 'unit' => 'PCS', 'warehouse_code' => 'GUDANG 1', 'on_hand' => 65, 'reserved' => 1, 'available' => 64];
        $this->serve([['item_code' => 'SSP.00010', 'on_hand' => 9, 'available' => 9] + $row, $row]);
        $adapter = app(ErpAdapterResolver::class)->make('ERP-A');

        $this->assertSame([65.0, 1.0, 64.0, 'PCS'], array_values(get_object_vars($adapter->stock('SSP.0001', 'GUDANG 1'))));
        $this->assertNull($adapter->stock('SSP.0001', 'GUDANG 2'));
    }

    /** @param list<array<string, mixed>> $transfers */
    private function serveTransfers(array $transfers): void
    {
        Http::swap(new Factory);
        Http::fake(fn (Request $r) => Http::response(['data' => str_contains($r->url(), '/stock-transfers') ? $transfers : [], 'meta' => ['last_page' => 1]]));
    }

    /** @param array<string, mixed> $over */
    private function transfer(string $number, string $status, array $over = []): array
    {
        return $over + [
            'number' => $number, 'date' => '2026-12-11', 'status' => $status, 'from_warehouse_code' => 'GUDANG 1', 'to_warehouse_code' => 'GUDANG 3',
            'note' => 'Untuk proyek', 'updated_at' => '2026-12-14T09:00:00+00:00',
            'items' => [['line' => 1, 'item_code' => 'SSP.0001', 'description' => 'Selang', 'qty' => 2, 'unit' => 'PCS']],
        ];
    }

    public function test_warehouse_transfers_are_not_read_until_switched_on(): void
    {
        $this->serveTransfers([$this->transfer('TRF/1', 'OPEN')]);
        $this->assertSame('succeeded', $this->syncNow());
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), '/stock-transfers'));
        $this->assertSame(0, DistributionRequest::query()->where('source', 'erp')->count());
    }

    public function test_a_switched_on_transfer_moves_goods_between_the_two_warehouses(): void
    {
        config(['erp.transfer_statuses' => ['OPEN']]);
        $from = Location::factory()->warehouse()->erpMapped('GUDANG 1')->create(['name' => 'Gudang Satu']);
        $to = Location::factory()->warehouse()->erpMapped('GUDANG 3')->create(['name' => 'Gudang Tiga']);
        $this->serveTransfers([$this->transfer('TRF/1', 'OPEN'), $this->transfer('TRF/2', 'OTHER'), $this->transfer('TRF/3', 'OPEN', ['date' => '2026-12-09'])]);

        $this->assertSame('succeeded', $this->syncNow());
        $request = DistributionRequest::query()->where('source', 'erp')->sole();
        $this->assertSame(['TRF/1', 'MOV', 'Untuk proyek'], [$request->business_ref_no, $request->requestType->code, $request->description]);
        $this->assertSame([[$from->id, 'pickup'], [$to->id, 'delivery']], $request->locations()->orderBy('seq')->get()->map(fn ($s) => [$s->location_id, $s->role])->all());
        $this->assertSame(['SSP.0001', 'transfer'], [$request->items()->sole()->item_code, $request->items()->sole()->direction]);

        $this->serveTransfers([$this->transfer('TRF/1', 'CANCELLED', ['updated_at' => '2026-12-15T09:00:00+00:00'])]);
        $this->syncNow();
        $this->assertDatabaseHas('request_warnings', ['code' => 'ERP_DOCUMENT_CANCELLED']);
    }

    public function test_a_transfer_without_an_origin_is_refused_instead_of_leaving_from_the_configured_warehouse(): void
    {
        config(['erp.transfer_statuses' => ['OPEN']]);
        $this->serveTransfers([$this->transfer('TRF/1', 'OPEN', ['from_warehouse_code' => null])]);
        $this->syncNow();
        $this->assertSame(0, DistributionRequest::query()->where('source', 'erp')->count());
        $this->assertDatabaseHas('erp_sync_run_items', ['reason_code' => 'PAYLOAD_INVALID']);
    }

    public function test_changes_within_one_second_are_put_in_order(): void
    {
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00.900000Z'),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00.100000Z'),
        ]);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame(2, DistributionRequest::query()->where('source', 'erp')->count());
    }

    public function test_an_order_the_dms_does_not_take_may_be_incomplete(): void
    {
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00'),
            $this->order('SO/2', 'DRAFT', '2026-12-12T09:00:00+00:00', ['number' => null, 'date' => null, 'items' => null]),
        ]);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame('SO/1', DistributionRequest::query()->where('source', 'erp')->sole()->business_ref_no);
    }

    public function test_one_broken_order_is_reported_by_itself_and_the_others_are_taken(): void
    {
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00'),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T10:00:00+00:00', ['items' => null]),
            $this->order('SO/3', 'CONFIRMED', 'not a time'),
        ]);
        $this->assertSame('partial', $this->syncNow());
        $this->assertSame('SO/1', DistributionRequest::query()->where('source', 'erp')->sole()->business_ref_no);
        foreach (['SO/2' => 'items', 'SO/3' => 'updated_at'] as $number => $field) {
            $item = ErpSyncRunItem::query()->where('doc_no', $number)->sole();
            $this->assertSame(['failed', 'PAYLOAD_INVALID', [$field]], [$item->outcome, $item->reason_code, $item->field_names]);
        }
    }

    public function test_a_customer_that_cannot_be_copied_does_not_stop_the_orders(): void
    {
        Customer::creating(fn () => throw new \RuntimeException('database refused'));
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', '2026-12-12T08:00:00+00:00', ['customer' => 'PT BARU', 'delivery_address' => 'Jl. Pabrik 9']),
            $this->order('SO/2', 'CONFIRMED', '2026-12-12T09:00:00+00:00'),
        ]);
        $this->assertSame('succeeded', $this->syncNow());
        $this->assertSame(2, DistributionRequest::query()->where('source', 'erp')->count());
        $this->assertDatabaseHas('request_warnings', ['code' => 'ERP_NEEDS_COMPLETION']);
    }

    public function test_a_failed_run_says_which_call_failed_and_why(): void
    {
        $answers = [
            'ERP_AUTH_FAILED' => [[401, 'HTTP 401'], [403, 'HTTP 403']],
            'ERP_UNREACHABLE' => [[404, 'HTTP 404'], [429, 'HTTP 429'], [500, 'HTTP 500']],
        ];
        foreach ($answers as $code => $cases) {
            foreach ($cases as [$status, $text]) {
                Http::swap(new Factory);
                Http::fake(fn () => Http::response(['error' => ['message' => 'text of the ERP']], $status));
                $run = $this->sync(app(ErpAdapterResolver::class)->make('ERP-A'));
                $this->assertSame(['failed', $code], [$run->status, $run->error_code]);
                $this->assertStringContainsString('/sales-orders', $run->error_message);
                $this->assertStringContainsString($text, $run->error_message);
                $this->assertStringNotContainsString('text of the ERP', $run->error_message);
            }
        }

        $order = $this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00');
        unset($order['delivery_method']);
        $this->serve([$order]);
        $run = $this->sync(app(ErpAdapterResolver::class)->make('ERP-A'));
        $this->assertSame('PAYLOAD_INVALID', $run->error_code);
        $this->assertStringContainsString('data.*.delivery_method', $run->error_message);
    }

    public function test_the_steps_of_the_warehouse_are_kept_without_touching_the_request(): void
    {
        $pickup = fn (string $status, array $over = []): array => $over + ['status' => $status, 'warehouse_code' => 'GUDANG 1', 'warehouse_name' => 'Gudang Satu', 'prepared_at' => '2026-12-12T08:00:00+07:00', 'handed_over_at' => null, 'taken_by' => 'Nama Orang'];
        $serve = fn (string $time, array $pickups) => $this->serve([$this->order('SO/1', 'CONFIRMED', $time, ['pickups' => $pickups])]);

        $serve('2026-12-12T09:00:00+00:00', []);
        $this->syncNow();
        $request = DistributionRequest::query()->where('source', 'erp')->sole();
        $this->assertSame([], $request->erp_pickups);
        $stamp = $request->updated_at;

        $this->travel(5)->minutes();
        $request->locations()->where('role', 'pickup')->update(['location_name' => 'GUDANG 1']);
        $serve('2026-12-12T10:00:00+00:00', [$pickup('HANDED_OVER', ['handed_over_at' => 'not a time'])]);
        $this->assertSame('succeeded', $this->syncNow());
        $request->refresh();
        $this->assertEquals([['warehouse' => 'Gudang Satu', 'status' => 'HANDED_OVER', 'preparedAt' => '2026-12-12T01:00:00+00:00', 'readyAt' => null, 'handedOverAt' => null]], $request->erp_pickups);
        $this->assertStringNotContainsString('Nama Orang', $request->toJson());
        $this->assertTrue($stamp->equalTo($request->updated_at), 'an open form does not go stale');
        $this->assertDatabaseHas('erp_sync_run_items', ['reason_code' => 'GOODS_HANDED_OVER', 'distribution_request_id' => $request->id]);
    }

    public function test_the_order_itself_names_the_warehouse_of_lines_nobody_prepares_yet(): void
    {
        config(['erp.home_location_code' => null]);
        foreach ([1, 2, 3] as $n) {
            Location::factory()->warehouse()->erpMapped("GUDANG {$n}")->create(['name' => "GUDANG {$n}"]);
        }
        $line = fn (int $n, ?string $warehouse): array => ['line' => $n, 'item_code' => "SSP.000{$n}", 'description' => 'Selang', 'qty' => 2, 'unit' => 'PCS', 'warehouse_code' => $warehouse];
        $pickup = fn (array $lines): array => ['status' => 'PREPARED', 'warehouse_code' => 'GUDANG 3', 'items' => array_map(fn (int $n) => ['line' => $n, 'qty' => 2], $lines)];
        $at = '2026-12-12T09:00:00+00:00';
        $items = [$line(1, 'GUDANG 1'), $line(2, 'GUDANG 2'), $line(3, 'GUDANG 2')];
        $this->serve([
            $this->order('SO/1', 'CONFIRMED', $at, ['items' => $items, 'pickups' => []]),
            $this->order('SO/2', 'CONFIRMED', $at, ['items' => $items, 'pickups' => [$pickup([1])]]),
            $this->order('SO/3', 'CONFIRMED', $at, ['items' => $items, 'pickups' => [$pickup([])]]),
            $this->order('SO/4', 'CONFIRMED', $at, ['items' => [$line(1, null)]]),
        ]);
        $this->syncNow();

        $from = fn (string $no): array => DistributionRequest::query()->where('business_ref_no', $no)->sole()->locations()->where('role', 'pickup')->orderBy('seq')->pluck('location_name')->all();
        $this->assertSame(['GUDANG 1', 'GUDANG 2'], $from('SO/1'));
        $this->assertSame(['GUDANG 3', 'GUDANG 2'], $from('SO/2'));
        $this->assertSame(['GUDANG 3'], $from('SO/3'));
        $this->assertSame('in_review', DistributionRequest::query()->where('business_ref_no', 'SO/4')->sole()->status->value, 'no warehouse from the ERP: the planner picks one on the plan');
    }

    public function test_a_wrong_warehouse_is_corrected_although_the_order_did_not_change_in_the_erp(): void
    {
        foreach ([1, 3] as $n) {
            Location::factory()->warehouse()->erpMapped("GUDANG {$n}")->create(['name' => "GUDANG {$n}"]);
        }
        $old = Location::factory()->warehouse()->create(['name' => 'Gudang 4']);
        $pickups = [['status' => 'PREPARED', 'warehouse_code' => 'GUDANG 1'], ['status' => 'PREPARED', 'warehouse_code' => 'GUDANG 3']];
        $orders = array_map(fn (int $n) => $this->order("SO/{$n}", 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['pickups' => $pickups]), [1, 2, 3]);
        $this->serve($orders);
        $this->syncNow();

        $request = fn (int $n): DistributionRequest => DistributionRequest::query()->where('business_ref_no', "SO/{$n}")->sole();
        foreach ([1, 2, 3] as $n) { // as an earlier release left them: the home warehouse
            $request($n)->locations()->where('role', 'pickup')->where('seq', 2)->delete();
            $request($n)->locations()->where('role', 'pickup')->update(['location_id' => $old->id, 'location_name' => $old->name]);
        }
        $request(2)->forceFill(['last_human_edit_at' => now()])->save();
        $request(3)->forceFill(['status' => 'planned'])->save();
        Cache::flush();

        $this->serve($orders);
        $this->syncNow();
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'updated_since'));

        $from = fn (int $n): array => $request($n)->locations()->where('role', 'pickup')->orderBy('seq')->pluck('location_name')->all();
        $this->assertSame(['GUDANG 1', 'GUDANG 3'], $from(1));
        $this->assertSame(['Gudang 4'], $from(2), 'what a person edited stays');
        $this->assertSame(['Gudang 4'], $from(3), 'a planned request stays');

        $stamp = $request(1)->updated_at;
        $this->travel(5)->minutes();
        $this->serve($orders);
        $this->syncNow();
        $this->assertTrue($stamp->equalTo($request(1)->updated_at), 'corrected once, then left alone');
    }

    public function test_goods_that_are_ready_to_be_picked_up_are_told_apart_from_prepared_ones(): void
    {
        $ready = ['prepared_at' => '2026-12-12T08:00:00+07:00', 'ready_at' => '2026-12-12T08:30:00+07:00'];
        $this->serve([$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['pickups' => [
            ['status' => 'PREPARED'],
            ['status' => 'PREPARED'] + $ready,
            ['status' => 'Ready for pickup'],
            ['status' => 'HANDED_OVER'] + $ready,
            ['status' => 'CANCELLED'] + $ready,
        ]])]);
        $this->syncNow();

        $pickups = DistributionRequest::query()->where('source', 'erp')->sole()->erp_pickups;
        $this->assertSame(['PREPARED', 'READY', 'READY', 'HANDED_OVER', 'CANCELLED'], array_column($pickups, 'status'));
        $this->assertSame('2026-12-12T01:30:00+00:00', $pickups[1]['readyAt']);
    }

    public function test_orders_kept_without_the_ready_step_are_read_once_more(): void
    {
        $orders = [$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['pickups' => [['status' => 'PREPARED', 'ready_at' => '2026-12-12T08:30:00+07:00']]]), $this->order('SO/2', 'CONFIRMED', '2026-12-14T09:00:00+00:00')];
        $this->serve($orders);
        $this->syncNow();
        $old = [['warehouse' => null, 'status' => 'PREPARED', 'preparedAt' => null, 'handedOverAt' => null]];
        $request = DistributionRequest::query()->where('business_ref_no', 'SO/1')->sole();
        $request->forceFill(['erp_pickups' => $old])->save();
        Cache::put('erp:pickups-read:'.$request->erp_system, true); // the first re-read was already used
        Cache::forget('erp:warehouses-corrected:'.$request->erp_system);

        $this->serve($orders);
        $this->syncNow();
        $this->assertSame('READY', $request->refresh()->erp_pickups[0]['status']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'updated_since'));

        $this->serve($orders);
        $this->syncNow();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'updated_since'));
    }

    public function test_orders_from_before_the_warehouse_steps_were_kept_are_read_once_more(): void
    {
        $orders = [$this->order('SO/1', 'CONFIRMED', '2026-12-12T09:00:00+00:00', ['pickups' => [['status' => 'PREPARED', 'warehouse_code' => 'GUDANG 1']]]), $this->order('SO/2', 'CONFIRMED', '2026-12-14T09:00:00+00:00')];
        $this->serve($orders);
        $this->syncNow();
        DistributionRequest::query()->update(['erp_pickups' => null]);
        Cache::forget('erp:warehouses-corrected:'.config('erp.system')); // taken by an earlier release

        $this->serve($orders);
        $this->syncNow();
        $this->assertSame('PREPARED', DistributionRequest::query()->where('business_ref_no', 'SO/1')->sole()->erp_pickups[0]['status']);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'updated_since'));

        DistributionRequest::query()->update(['erp_pickups' => null]);
        $this->serve($orders);
        $this->syncNow();
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'updated_since'));
    }
}
