<?php

namespace Tests\Support;

use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Integrations\Erp\Sync\ErpSyncService;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Locations\Models\Location;
use Carbon\CarbonImmutable;
use Database\Seeders\DmsSeeder;
use Illuminate\Support\Carbon;

/**
 * Setup of the ERP sync tests (T-070): seeded request types and departments, one ERP connection, the company's own
 * site and two partner locations mapped by `erp_partner_code`, a frozen clock and the fixture-based mock.
 */
trait ErpSyncFixtures
{
    protected Location $home;

    protected function setUpErp(): void
    {
        CarbonImmutable::setTestNow('2026-12-15 12:00:00');
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->seed(DmsSeeder::class);
        ErpConnection::forceCreate(['system' => 'ERP-A', 'base_url' => 'https://erp.example.test', 'auth_type' => 'api_key', 'is_active' => true, 'interval_minutes' => 15]);
        $this->home = Location::factory()->warehouse()->withCoordinates(-6.2, 106.8)->create(['name' => 'Gudang Utama']);
        Location::factory()->erpMapped('CUST-001')->create(['name' => 'Customer A']);
        Location::factory()->erpMapped('SUPP-001')->create(['name' => 'Supplier A']);
        config([
            'erp.default_department_code' => 'SALES',
            'erp.home_location_code' => $this->home->code,
        ]);
    }

    protected function erpMock(string $fixture): MockErpAdapter
    {
        return MockErpAdapter::fromFile('ERP-A', base_path('tests/Fixtures/erp/'.$fixture.'.json'));
    }

    protected function sync(ErpSourceAdapter $adapter, string $trigger = 'schedule'): ErpSyncRun
    {
        return app(ErpSyncService::class)->run('ERP-A', $trigger, null, null, $adapter);
    }

    /** A valid ERP payload; `$over` replaces top-level keys. */
    protected function erpDoc(string $type, string $no, int $revision, string $changedAt, array $over = []): array
    {
        return array_merge([
            'doc_type' => $type, 'doc_no' => $no, 'revision' => $revision, 'changed_at' => $changedAt, 'cancelled' => false,
            'partner' => ['code' => 'CUST-001', 'name' => 'Customer A'],
            'lines' => [['description' => 'Semen', 'qty' => 10, 'uom' => 'bag', 'weight_kg' => 500]],
        ], $over);
    }

    protected function setOf(MockErpAdapter $adapter, array ...$documents): MockErpAdapter
    {
        $adapter->load(['documents' => $documents]);

        return $adapter;
    }
}
