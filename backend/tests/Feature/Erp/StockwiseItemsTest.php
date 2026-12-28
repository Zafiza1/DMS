<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpItemUnit;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** Items searched in the ERP while a request is typed; nothing is copied into DMS. */
class StockwiseItemsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/requests/erp-items';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        config(['erp.driver' => 'http', 'erp.allowed_hosts' => ['erp.example.test']]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        (new ErpConnection)->forceFill([
            'system' => config('erp.system'), 'base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'is_active' => false, 'interval_minutes' => 60, 'secret' => 'test-key-123',
        ])->save();
        $this->as('distadmin');
    }

    private function as(string $name): void
    {
        $this->actingAs(User::where('email', "{$name}@dms.local")->firstOrFail());
    }

    /** @param array<string, mixed> $over */
    private function item(string $code, array $over = []): array
    {
        return $over + ['code' => $code, 'name' => "Barang {$code}", 'kind' => 'BARANG', 'type' => 'CONSUMABLE', 'unit' => 'PCS', 'is_active' => true];
    }

    public function test_it_searches_one_page_of_active_goods(): void
    {
        Http::fake(['*' => Http::response([
            'data' => [$this->item('A.1'), $this->item('J.1', ['kind' => 'JASA']), $this->item('A.2', ['is_active' => false]), $this->item('L.1', ['kind' => 'LIQUID', 'unit' => null])],
            'meta' => ['page' => 1, 'last_page' => 93],
        ])]);

        $this->getJson(self::URL.'?search='.urlencode('  baut m10 '))->assertOk()->assertExactJson(['data' => ['ok' => true, 'items' => [
            ['code' => 'A.1', 'name' => 'Barang A.1', 'uom' => 'PCS'], ['code' => 'L.1', 'name' => 'Barang L.1', 'uom' => null],
        ]]]);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/v1/items?') && $r['search'] === 'baut m10' && $r['is_active'] === 'true');
    }

    public function test_an_erp_failure_is_an_answer_not_an_error(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'missing_scope']], 403)]);
        $this->getJson(self::URL.'?search=baut')->assertOk()->assertJsonPath('data.ok', false)->assertJsonPath('data.error', 'ERP_AUTH_FAILED');
    }

    public function test_a_payload_with_unexpected_fields_is_refused(): void
    {
        Http::fake(['*' => Http::response(['data' => [['code' => 'A.1']], 'meta' => ['last_page' => 1]])]);
        $this->getJson(self::URL.'?search=baut')->assertOk()->assertJsonPath('data.error', 'PAYLOAD_INVALID');
    }

    public function test_the_units_of_one_item_are_read_without_unusable_ratios(): void
    {
        $row = fn (string $item, string $unit, ?float $ratio): array => ['id' => 1, 'item_code' => $item, 'unit' => $unit, 'ratio' => $ratio, 'base_unit' => 'PCS'];
        Http::fake(['*' => Http::response(['data' => [$row('A.1', 'BOX', 12), $row('A.1', 'PACK', 0), $row('A.1', 'SET', null), $row('A.2', 'BOX', 20)], 'meta' => ['last_page' => 1]])]);

        $units = app(ErpAdapterResolver::class)->make((string) config('erp.system'))->itemUnits('A.1');

        $this->assertEquals([new ErpItemUnit('BOX', 12, 'PCS')], $units);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/api/v1/item-units?') && $r['item_code'] === 'A.1');
    }

    public function test_it_needs_two_characters_and_the_right_to_enter_requests(): void
    {
        Http::fake();
        $this->getJson(self::URL.'?search=b')->assertUnprocessable();
        $this->as('supervisor');
        $this->getJson(self::URL.'?search=baut')->assertForbidden();
        Http::assertNothingSent();
    }
}
