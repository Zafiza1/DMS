<?php

namespace Tests\Feature\Erp;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Security\HostResolver;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** All master data of the ERP in one go: warehouses, sites, customers with their addresses, employees. */
class ErpMasterSyncTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/integrations/erp/master-data';

    /** @var array<string, list<array<string, mixed>>|int> rows, or an HTTP status, by path */
    private array $lists;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
        config(['erp.driver' => 'http', 'erp.allowed_hosts' => ['erp.example.test']]);
        $this->app->instance(HostResolver::class, new FakeHostResolver(['erp.example.test' => [['93.184.216.34']]]));
        (new ErpConnection)->forceFill([
            'system' => config('erp.system'), 'base_url' => 'https://erp.example.test/api/v1', 'auth_type' => 'bearer', 'is_active' => true, 'interval_minutes' => 60, 'secret' => 'test-key-123',
        ])->save();
        $this->actingAs(User::where('email', 'superadmin@dms.local')->firstOrFail());
        $this->lists = [
            '/warehouses' => [['code' => 'GDG 1', 'name' => 'Gudang Satu', 'address' => 'Jl. Gudang 1', 'is_active' => true]],
            '/organization/sites' => [
                ['code' => 'S1', 'name' => 'Kantor Pusat', 'address' => 'Jl. Pusat 1', 'is_active' => true],
                ['code' => 'S2', 'name' => 'GUDANG SATU', 'address' => null, 'is_active' => true],
            ],
            '/customers' => [
                ['id' => 1, 'code' => 'C1', 'name' => 'PT Satu', 'address' => 'Jl. Satu', 'phone' => '021', 'email' => 'satu@example.test', 'is_active' => true],
                ['id' => 2, 'code' => 'C2', 'name' => 'PT Tutup', 'address' => 'Jl. Tutup', 'phone' => null, 'email' => null, 'is_active' => false],
                ['id' => 3, 'code' => 'C3', 'name' => null, 'address' => null, 'phone' => null, 'email' => null, 'is_active' => true],
            ],
            '/customer-addresses' => [
                ['id' => 5, 'customer_id' => 1, 'name' => 'Pabrik', 'address' => 'Jl. Pabrik 5', 'contact_person' => 'Budi Contoh', 'phone' => '0800', 'is_active' => true],
                ['id' => 6, 'customer_id' => 1, 'name' => 'Kosong', 'address' => null, 'contact_person' => null, 'phone' => null, 'is_active' => true],
            ],
            '/organization/employees' => [
                $this->employee(11, 'Siti Contoh', ['department' => 'operasional uji', 'site_code' => 'S1']),
                $this->employee(12, 'Andi Contoh', ['department' => 'Tidak Dikenal']),
                $this->employee(13, 'Lama Contoh', ['is_active' => false]),
            ],
        ];
        Department::create(['code' => 'OPSUJI', 'name' => 'Operasional Uji', 'is_active' => true]);
        $this->serve();
    }

    /** @param array<string, mixed> $over */
    private function employee(int $id, string $name, array $over = []): array
    {
        return $over + ['id' => $id, 'name' => $name, 'position' => 'Staf', 'department' => null, 'site_code' => null, 'is_active' => true];
    }

    private function serve(): void
    {
        Http::swap(new Factory);
        Http::fake(function (Request $r) {
            $rows = $this->lists[substr((string) parse_url($r->url(), PHP_URL_PATH), strlen('/api/v1'))];

            return is_int($rows) ? Http::response([], $rows) : Http::response(['data' => $rows, 'meta' => ['last_page' => 1]]);
        });
    }

    /** @return array<string, mixed> */
    private function pull(): array
    {
        $this->postJson(self::URL)->assertStatus(202);

        return $this->getJson(self::URL)->assertOk()->json('data');
    }

    public function test_it_takes_all_active_master_data(): void
    {
        $this->assertNull($this->getJson(self::URL)->assertOk()->json('data'));
        $result = $this->pull();

        $this->assertSame('succeeded', $result['status']);
        $this->assertSame(['created' => 1, 'linked' => 0, 'updated' => 0, 'unchanged' => 0, 'inactive' => 0, 'failed' => 0, 'error' => null], $result['sections']['warehouses']);
        $this->assertSame([1, 1], [$result['sections']['sites']['created'], $result['sections']['sites']['unchanged']], 'a site that is a warehouse is not made twice');
        $this->assertSame([2, 1], [$result['sections']['customers']['created'], $result['sections']['customers']['inactive']]);
        $this->assertSame([2, 1], [$result['sections']['employees']['created'], $result['sections']['employees']['inactive']]);
        $this->assertSame([['Tidak Dikenal'], 0], [$result['newDepartments'], $result['employeePhones']]);

        $this->assertSame(['021', 'satu@example.test'], [Customer::query()->sole()->contact_phone, Customer::query()->sole()->email]);
        $this->assertEqualsCanonicalizing(['Gudang Satu', 'Kantor Pusat', 'PT Satu', 'PT Satu - Pabrik'], Location::query()->pluck('name')->all());
        $siti = Employee::query()->where('name', 'Siti Contoh')->sole();
        $this->assertSame(['ERP-11', 'Operasional Uji', 'Staf', 'S1'], [$siti->employee_no, $siti->department->name, $siti->position, $siti->site_code]);
        $this->assertSame('Tidak Dikenal', Employee::query()->where('name', 'Andi Contoh')->sole()->department->name);
    }

    public function test_a_second_pull_changes_nothing(): void
    {
        $this->pull();
        $before = [Location::count(), Customer::count(), Employee::count()];
        $result = $this->pull();
        $this->assertSame($before, [Location::count(), Customer::count(), Employee::count()]);
        foreach ($result['sections'] as $name => $section) {
            $this->assertSame([0, 0, 0], [$section['created'], $section['linked'], $section['updated']], $name);
        }
    }

    public function test_an_employee_follows_the_erp_but_keeps_what_only_the_dms_holds(): void
    {
        $mine = Employee::factory()->create(['employee_no' => 'K-001', 'name' => 'siti  contoh', 'phone' => '0811', 'notes' => 'catatan', 'position' => 'Lama']);
        $this->assertSame(1, $this->pull()['sections']['employees']['linked']);
        $mine->refresh();
        $this->assertSame(['K-001', 'Siti Contoh', '0811', 'catatan', 'Staf'], [$mine->employee_no, $mine->name, $mine->phone, $mine->notes, $mine->position]);

        $this->lists['/organization/employees'][0]['is_active'] = false;
        $this->lists['/organization/employees'][0]['position'] = null;
        $this->assertSame(1, $this->pull()['sections']['employees']['updated']);
        $this->assertSame([false, 'Staf'], [$mine->refresh()->is_active, $mine->position]);
    }

    public function test_departments_of_the_erp_are_made_once_and_phones_follow_the_erp(): void
    {
        $this->lists['/organization/employees'] = [
            $this->employee(21, 'Satu', ['department' => 'KA. MAINTENANCE DISTRIBUSI', 'phone' => '0812-1111 / 0813-2222']),
            $this->employee(22, 'Dua', ['department' => 'KA. MAINTENANCE DISTRIK', 'phone' => null]),
            $this->employee(23, 'Tiga', ['department' => 'ka.  maintenance distrik', 'phone' => '-']),
            $this->employee(24, 'Keluar', ['department' => 'LAMA', 'is_active' => false]),
        ];
        $result = $this->pull();

        $this->assertSame([['KA. MAINTENANCE DISTRIBUSI', 'KA. MAINTENANCE DISTRIK'], 1], [$result['newDepartments'], $result['employeePhones']]);
        $this->assertSame(['KA. MAINTENANCE DIST', 'KA. MAINTENANCE DI-2'], Department::query()->where('name', 'like', 'KA.%')->orderBy('name')->pluck('code')->all());
        $this->assertSame('0812-1111', Employee::query()->where('name', 'Satu')->value('phone'));
        $this->assertSame(Employee::query()->where('name', 'Dua')->value('department_id'), Employee::query()->where('name', 'Tiga')->value('department_id'));
        $this->assertDatabaseMissing('departments', ['name' => 'LAMA']);

        // A number typed in DMS stays while the ERP has none; the next pull makes nothing new.
        Employee::query()->where('name', 'Dua')->update(['phone' => '0899']);
        $this->assertSame([], $this->pull()['newDepartments']);
        $this->assertSame('0899', Employee::query()->where('name', 'Dua')->value('phone'));
    }

    public function test_an_employee_shows_the_name_of_the_erp_site(): void
    {
        $this->pull();
        $siti = Employee::query()->where('name', 'Siti Contoh')->sole();
        $this->getJson("/api/v1/employees/{$siti->id}")->assertOk()->assertJsonPath('data.siteCode', 'S1')->assertJsonPath('data.siteName', 'Kantor Pusat');

        $siti->update(['site_code' => 'LAIN']);
        $this->getJson("/api/v1/employees/{$siti->id}")->assertJsonPath('data.siteName', 'LAIN'); // not a site of the ERP
    }

    public function test_people_of_the_crew_departments_become_crew_once(): void
    {
        $this->lists['/organization/employees'] = [
            $this->employee(31, 'Sopir', ['department' => 'DRIVER', 'phone' => '081211112222']),
            $this->employee(32, 'Kernet', ['department' => 'helper']),
            $this->employee(33, 'Sopir Direktur', ['department' => 'DRIVER DIREKTUR']),
            $this->employee(34, 'Keluar', ['department' => 'DRIVER', 'is_active' => false]),
        ];
        $this->assertSame(2, $this->pull()['newCrew']);
        $crew = CrewMember::query()->orderByDesc('name')->get();
        $this->assertSame([['Sopir', 'driver', true], ['Kernet', 'helper', false]], $crew->map(fn (CrewMember $c) => [$c->name, $c->role->value, $c->lacksLicense()])->all());
        $this->assertSame('081211112222', $crew[0]->phone);

        // What the office decides stays, and nobody is made twice.
        $crew[0]->update(['is_active' => false]);
        $this->assertSame(0, $this->pull()['newCrew']);
        $this->assertFalse($crew[0]->fresh()->is_active);

        // An employee who was already here is picked up as well.
        $crew[1]->update(['employee_id' => null]);
        $result = $this->pull();
        $this->assertSame([1, 1], [$result['newCrew'], $result['sections']['employees']['updated']]);
    }

    public function test_two_people_with_one_name_are_never_linked_by_name(): void
    {
        $mine = Employee::factory()->create(['name' => 'Siti Contoh']);
        $this->lists['/organization/employees'][] = $this->employee(14, 'Siti Contoh');
        $this->pull();
        $this->assertNull($mine->refresh()->erp_employee_id);
        $this->assertSame(3, Employee::query()->where('name', 'Siti Contoh')->count());
    }

    public function test_blank_fields_are_filled_and_filled_ones_are_kept(): void
    {
        $customer = Customer::factory()->create(['name' => 'PT Satu', 'contact_phone' => '0899', 'email' => null, 'erp_partner_code' => null]);
        $this->pull();
        $this->assertSame(['0899', 'satu@example.test'], [$customer->refresh()->contact_phone, $customer->email]);
    }

    public function test_one_list_that_cannot_be_read_does_not_stop_the_others(): void
    {
        $this->lists['/organization/employees'] = 403;
        $result = $this->pull();
        $this->assertSame('partial', $result['status']);
        $this->assertStringContainsString('/organization/employees: HTTP 403', $result['sections']['employees']['error']);
        $this->assertSame(2, $result['sections']['customers']['created']);
    }

    public function test_one_row_the_database_refuses_does_not_stop_the_others(): void
    {
        Employee::creating(function (Employee $e): void {
            throw_if($e->name === 'Siti Contoh', new \RuntimeException('refused'));
        });
        $result = $this->pull();
        $this->assertSame([1, 1, 'partial'], [$result['sections']['employees']['created'], $result['sections']['employees']['failed'], $result['status']]);
    }

    public function test_the_daily_command_pulls_only_with_an_active_real_connection(): void
    {
        ErpConnection::query()->update(['is_active' => false]);
        $this->artisan('dms:erp-master-sync')->assertSuccessful();
        $this->assertSame(0, Employee::count());
        ErpConnection::query()->update(['is_active' => true]);
        $this->artisan('dms:erp-master-sync')->assertSuccessful();
        $this->assertSame(2, Employee::count());
    }

    public function test_only_who_manages_the_connection_may_use_it(): void
    {
        $this->actingAs(User::where('email', 'distadmin@dms.local')->firstOrFail());
        $this->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL)->assertForbidden();
    }
}
