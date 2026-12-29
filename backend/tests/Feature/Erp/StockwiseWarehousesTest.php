<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Locations\Models\Location;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** STOCKWISE warehouses into the location master. DNS and HTTP are faked; the payload has the shape of the real API. */
class StockwiseWarehousesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/integrations/erp/warehouses';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        config(['erp.driver' => 'http', 'erp.allowed_hosts' => ['erp.example.test']]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        (new ErpConnection)->forceFill([
            'system' => config('erp.system'), 'base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'is_active' => false, 'interval_minutes' => 60, 'secret' => 'test-key-123',
        ])->save();
        $this->actingAs(User::where('email', 'superadmin@dms.local')->firstOrFail());
    }

    /** @param list<string> $names */
    private function page(array $names, int $page = 1, int $last = 1): array
    {
        return [
            'data' => array_map(fn (string $n) => ['code' => $n, 'name' => $n, 'address' => null, 'is_active' => true, 'updated_at' => '2026-09-09T02:03:01+00:00'], $names),
            'meta' => ['page' => $page, 'per_page' => 100, 'total' => 3, 'last_page' => $last],
        ];
    }

    public function test_it_lists_links_and_creates_the_chosen_warehouses(): void
    {
        Http::fake(fn (Request $request) => Http::response(($request->data()['page'] ?? 1) == 1 ? $this->page(['GUDANG 5', 'GUDANG 1'], 1, 2) : $this->page(['ETALASE'], 2, 2)));
        $known = Location::factory()->warehouse()->create(['code' => 'GDG-1', 'name' => 'Gudang 1', 'address' => 'Alamat asli', 'erp_partner_code' => null]);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.ok', true)
            ->assertJsonPath('data.warehouses.*.code', ['ETALASE', 'GUDANG 1', 'GUDANG 5'])
            ->assertJsonPath('data.warehouses.*.status', ['new', 'match', 'new']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer test-key-123') && str_starts_with($r->url(), 'https://erp.example.test/api/v1/warehouses?'));

        $this->postJson(self::URL, ['codes' => ['GUDANG 1', 'GUDANG 5']])->assertOk()
            ->assertJsonPath('data.warehouses.*.status', ['new', 'linked', 'linked']);

        $this->assertSame(['GUDANG 1', 'Alamat asli'], [$known->fresh()->erp_partner_code, $known->fresh()->address]);
        $this->assertDatabaseHas('locations', ['code' => 'GUDANG-5', 'name' => 'GUDANG 5', 'erp_partner_code' => 'GUDANG 5', 'type' => 'warehouse']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'erp.warehouse_linked', 'entity_id' => $known->id]);

        $this->postJson(self::URL, ['codes' => ['GUDANG 1', 'GUDANG 5']])->assertOk();
        $this->assertSame(2, Location::count(), 'a repeated import changes nothing');
    }

    public function test_a_location_linked_to_another_erp_code_is_never_taken_over(): void
    {
        Http::fake(fn () => Http::response($this->page(['GUDANG 1'])));
        $other = Location::factory()->warehouse()->create(['name' => 'Gudang 1', 'erp_partner_code' => 'LAMA']);

        $this->postJson(self::URL, ['codes' => ['GUDANG 1']])->assertOk()->assertJsonPath('data.warehouses.0.status', 'linked');
        $this->assertSame('LAMA', $other->fresh()->erp_partner_code);
        $this->assertSame(2, Location::count());
    }

    public function test_an_erp_failure_is_a_code_and_changes_nothing(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'missing_scope']], 403)]);
        $this->getJson(self::URL)->assertOk()->assertExactJson(['data' => ['ok' => false, 'error' => 'ERP_AUTH_FAILED']]);
        $this->postJson(self::URL, ['codes' => ['GUDANG 1']])->assertOk()->assertJsonPath('data.ok', false);
        $this->assertSame(0, Location::count());
    }

    public function test_an_unexpected_payload_is_refused(): void
    {
        Http::fake(['*' => Http::response(['data' => [['name' => 'x']], 'meta' => ['last_page' => 1]])]);
        $this->getJson(self::URL)->assertOk()->assertJsonPath('data.error', 'PAYLOAD_INVALID');
    }

    public function test_the_connection_test_pings(): void
    {
        Http::fake(['https://erp.example.test/api/v1/ping' => Http::response(['data' => ['scopes' => ['warehouses.read']]])]);
        $this->postJson('/api/v1/integrations/erp/connection/test')->assertOk()->assertJsonPath('data.ok', true);
    }

    public function test_the_connection_test_names_the_rights_the_key_lacks(): void
    {
        $answer = function (array $data): TestResponse {
            Http::swap(new Factory);
            Http::fake(['*/ping' => Http::response($data)]);

            return $this->postJson('/api/v1/integrations/erp/connection/test')->assertOk()->assertJsonPath('data.ok', true);
        };
        $all = ['sales_orders.read', 'warehouses.read', 'stock.read', 'partners.read', 'items.read', 'masters.read', 'organization.read', 'deliveries.update'];

        $answer(['data' => ['scopes' => $all]])->assertJsonPath('data.missingRights', []);
        $answer(['data' => ['scopes' => array_slice($all, 1)]])->assertJsonPath('data.missingRights', ['sales_orders.read']);
        $answer(['data' => []])->assertJsonPath('data.missingRights', []); // the ERP does not say: nothing to report
        config(['erp.purchase_orders' => true]);
        $answer(['data' => ['scopes' => $all]])->assertJsonPath('data.missingRights', ['purchase_orders.read']);
    }

    public function test_only_who_manages_the_connection_may_use_it(): void
    {
        $this->actingAs(User::where('email', 'distadmin@dms.local')->firstOrFail());
        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, ['codes' => ['GUDANG 1']])->assertForbidden();
    }
}
