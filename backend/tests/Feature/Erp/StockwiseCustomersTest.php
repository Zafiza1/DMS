<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpPartner;
use App\Domain\Integrations\Erp\Mapping\ErpPartnerLocations;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** STOCKWISE customers and delivery addresses into the masters, with faked HTTP in the shape of the real API. */
class StockwiseCustomersTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/integrations/erp/customers';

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

    private function key(string $name, string $address): string
    {
        return ErpPartnerLocations::key($name, $address);
    }

    private function serve(): void
    {
        $customer = fn (int $id, string $name, ?string $address): array => ['id' => $id, 'code' => null, 'name' => $name, 'tax_no' => null, 'address' => $address, 'phone' => '021', 'email' => null, 'is_active' => true];
        $address = fn (int $id, int $customerId, string $label, string $text, bool $active = true): array => [
            'id' => $id, 'customer_id' => $customerId, 'customer' => 'x', 'name' => $label, 'address' => $text, 'contact_person' => 'Budi Contoh', 'phone' => null, 'email' => null, 'is_active' => $active,
        ];
        $lists = [
            '/customers' => [$customer(1, 'PT Banyak', 'Jl. Kantor'), $customer(2, 'PT Satu', 'Jl. Satu'), $customer(3, 'PT Kosong', null), $customer(4, 'PT Sama', 'Jl Sama 4')],
            '/customer-addresses' => [$address(8, 1, 'Pabrik', 'Jl. Pabrik 8, Bogor'), $address(5, 1, 'Gudang', 'Jl. Gudang 5'), $address(9, 4, 'Toko', 'Jl. Sama, 4')],
        ];
        Http::fake(fn (Request $r) => Http::response(['data' => $lists[str_contains($r->url(), 'customer-addresses') ? '/customer-addresses' : '/customers'], 'meta' => ['last_page' => 1]]));
    }

    public function test_it_lists_the_own_address_and_each_delivery_address_once(): void
    {
        $this->serve();
        Location::factory()->create(['type' => 'customer', 'name' => 'pt satu', 'erp_partner_code' => null]);

        $this->getJson(self::URL)->assertOk()
            ->assertJsonPath('data.customers.*.code', [$this->key('PT Banyak', 'Jl. Kantor'), $this->key('PT Banyak', 'Jl. Gudang 5'), $this->key('PT Banyak', 'Jl. Pabrik 8, Bogor'), 'PT Kosong', $this->key('PT Sama', 'Jl. Sama, 4'), $this->key('PT Satu', 'Jl. Satu')])
            ->assertJsonPath('data.customers.*.name', ['PT Banyak', 'PT Banyak - Gudang', 'PT Banyak - Pabrik', 'PT Kosong', 'PT Sama', 'PT Satu'])
            ->assertJsonPath('data.customers.*.address', ['Jl. Kantor', 'Jl. Gudang 5', 'Jl. Pabrik 8, Bogor', null, 'Jl. Sama, 4', 'Jl. Satu'])
            ->assertJsonPath('data.customers.*.status', ['new', 'new', 'new', 'new', 'new', 'match']);
        $this->assertSame(0, Customer::count(), 'looking changes nothing');
    }

    public function test_it_creates_or_links_the_customer_and_its_locations(): void
    {
        $this->serve();
        $known = Location::factory()->create(['type' => 'customer', 'name' => 'PT Satu', 'address' => 'Alamat DMS', 'erp_partner_code' => null]);
        $master = Customer::factory()->create(['name' => 'PT SATU', 'contact_phone' => '0800', 'erp_partner_code' => null]);
        $codes = [$this->key('PT Banyak', 'Jl. Kantor'), $this->key('PT Banyak', 'Jl. Gudang 5'), $this->key('PT Banyak', 'Jl. Pabrik 8, Bogor'), $this->key('PT Satu', 'Jl. Satu'), 'PT Kosong'];

        $this->postJson(self::URL, ['codes' => $codes])->assertOk()->assertJsonPath('data.customers.*.status', ['linked', 'linked', 'linked', 'linked', 'new', 'linked']);

        $this->assertSame([$this->key('PT Satu', 'Jl. Satu'), 'Alamat DMS'], [$known->fresh()->erp_partner_code, $known->fresh()->address]);
        $this->assertSame(['PT Satu', '0800'], [$master->fresh()->erp_partner_code, $master->fresh()->contact_phone]);
        $this->assertDatabaseHas('locations', ['erp_partner_code' => $this->key('PT Banyak', 'Jl. Pabrik 8, Bogor'), 'type' => 'customer', 'address' => 'Jl. Pabrik 8, Bogor', 'contact_name' => 'Budi Contoh']);
        $this->assertDatabaseHas('locations', ['erp_partner_code' => 'PT Kosong', 'address' => 'Belum diisi']);
        $this->assertSame(3, Customer::count(), 'three places, one customer');
        $this->assertDatabaseHas('audit_logs', ['action' => 'erp.customer_linked']);

        $before = [Customer::count(), Location::count()];
        $this->postJson(self::URL, ['codes' => $codes])->assertOk();
        $this->assertSame($before, [Customer::count(), Location::count()], 'a repeated import changes nothing');
    }

    public function test_an_order_finds_the_location_by_its_address(): void
    {
        $this->serve();
        $this->postJson(self::URL, ['codes' => [$this->key('PT Banyak', 'Jl. Kantor'), $this->key('PT Banyak', 'Jl. Gudang 5'), $this->key('PT Banyak', 'Jl. Pabrik 8, Bogor'), $this->key('PT Sama', 'Jl. Sama, 4'), $this->key('PT Satu', 'Jl. Satu')]])->assertOk();
        $find = fn (string $name, ?string $address): ?string => ErpPartnerLocations::resolve(new ErpPartner($name, $name, $address))?->erp_partner_code;

        $this->assertSame($this->key('PT Banyak', 'Jl. Pabrik 8, Bogor'), $find('PT Banyak', "jl pabrik 8\nBOGOR"));
        $this->assertSame($this->key('PT Banyak', 'Jl. Gudang 5'), $find('PT Banyak', 'Jl. Gudang 5'));
        $this->assertSame($this->key('PT Banyak', 'Jl. Kantor'), $find('PT Banyak', 'Jl. Kantor'), 'the own address of the customer');
        $this->assertSame($this->key('PT Sama', 'Jl. Sama, 4'), $find('PT Sama', 'Jl Sama 4'));
        $this->assertNull($find('PT Banyak', 'Jl. Lain'), 'several places and none fits: a person picks');
        $this->assertNull($find('PT Satu', 'Jl. Lain'), 'another address is another place');
        $this->assertSame($this->key('PT Satu', 'Jl. Satu'), $find('PT Satu', ' - '), 'no address: the only place known');
        Location::query()->where('erp_partner_code', $this->key('PT Satu', 'Jl. Satu'))->update(['address' => 'Jalan Satu Nomor 1']);
        $this->assertSame($this->key('PT Satu', 'Jl. Satu'), $find('PT Satu', 'Jl. Satu'), 'corrected in DMS, still the same place');
        $this->assertNull($find('PT', null));
    }

    public function test_only_who_manages_the_connection_may_use_it(): void
    {
        $this->actingAs(User::where('email', 'distadmin@dms.local')->firstOrFail());
        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, ['codes' => ['PT Satu']])->assertForbidden();
    }
}
