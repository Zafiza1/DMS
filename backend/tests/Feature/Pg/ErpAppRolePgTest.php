<?php

namespace Tests\Feature\Pg;

use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\PgTestCase;

/**
 * T-070 security review F2: the ERP pull as `dms_app` (DML only, no DELETE on runs and failures) with the longest
 * accepted document number, so column lengths and grants are real. Everything, including the fixtures, goes through
 * the dms_app connection inside one transaction that is rolled back.
 */
#[Group('pgsql')]
class ErpAppRolePgTest extends PgTestCase
{
    use ErpSyncFixtures;

    private ?string $previous = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = DB::getDefaultConnection();
        DB::setDefaultConnection('pgsql_app');
        DB::beginTransaction();

        Carbon::setTestNow('2026-12-15 12:00:00');
        CarbonImmutable::setTestNow('2026-12-15 12:00:00');
        Department::firstOrCreate(['code' => 'SALES'], ['name' => 'Sales']);
        RequestType::firstOrCreate(['code' => 'DLV'], ['name' => 'Delivery', 'requires_business_ref' => true]);
        RequestType::firstOrCreate(['code' => 'PUP'], ['name' => 'Pickup', 'requires_business_ref' => true]);
        ErpConnection::forceCreate(['system' => 'ERP-A', 'base_url' => 'https://erp.example.test', 'auth_type' => 'api_key', 'is_active' => true, 'interval_minutes' => 15]);
        $this->home = Location::factory()->warehouse()->create(['name' => 'Gudang Utama']);
        Location::factory()->erpMapped('CUST-001')->create(['name' => 'Customer A']);
        config(['erp.default_department_code' => 'SALES', 'erp.home_location_code' => $this->home->code]);
    }

    protected function tearDown(): void
    {
        // parent::setUp() skips this class off PostgreSQL before $previous is set.
        if ($this->previous !== null) {
            DB::rollBack();
            DB::setDefaultConnection($this->previous);
        }
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_runs_as_dms_app_with_the_longest_doc_number(): void
    {
        $no = str_repeat('7', 60);
        $adapter = new MockErpAdapter('ERP-A');

        $first = $this->sync($this->setOf($adapter, $this->erpDoc('SO', $no, 1, '2026-12-15T05:00:00+00:00')));
        $second = $this->sync($this->setOf($adapter, $this->erpDoc('SO', $no, 2, '2026-12-15T06:00:00+00:00', ['lines' => [['description' => 'Baru', 'qty' => 3, 'uom' => 'bag']]])));
        $third = $this->sync($this->setOf($adapter, ['doc_type' => 'SO', 'doc_no' => 'SO-BAD', 'revision' => 'x', 'changed_at' => '2026-12-15T07:00:00+00:00']));
        $fourth = $this->sync($this->setOf($adapter, $this->erpDoc('SO', 'SO-BAD', 1, '2026-12-15T07:00:00+00:00')));

        $request = DistributionRequest::where('erp_doc_no', $no)->firstOrFail();
        $this->assertSame(2, $request->erp_revision);
        $this->assertSame($no, $request->business_ref_no);
        $this->assertLessThanOrEqual(120, mb_strlen($request->channel_ref));
        $this->assertSame(1, $first->docs_created);
        $this->assertSame(1, $second->docs_updated);
        $this->assertSame(1, $third->docs_failed);
        $this->assertSame(1, $fourth->docs_created); // the failure record is closed with an UPDATE, never a DELETE
    }
}
