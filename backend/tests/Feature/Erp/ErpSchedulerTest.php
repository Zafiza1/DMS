<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Sync\ErpSyncRunner;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-072: the scheduled command (interval, inactive connection, mock in production) and the cache lock. */
class ErpSchedulerTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
    }

    public function test_runs_when_due_then_waits_for_the_interval(): void
    {
        $this->artisan('dms:erp-sync')->assertSuccessful();
        $this->assertSame(1, ErpSyncRun::where('trigger', 'schedule')->count());

        $this->artisan('dms:erp-sync')->assertSuccessful(); // interval 15 min not passed
        $this->assertSame(1, ErpSyncRun::count());

        $this->travel(16)->minutes();
        $this->artisan('dms:erp-sync')->assertSuccessful();
        $this->assertSame(2, ErpSyncRun::count());
    }

    public function test_inactive_connection_does_nothing(): void
    {
        ErpConnection::query()->update(['is_active' => false]);
        $this->artisan('dms:erp-sync')->assertSuccessful();
        $this->assertSame(0, ErpSyncRun::count());
    }

    public function test_mock_in_production_refuses(): void
    {
        $this->app['env'] = 'production';
        config(['erp.driver' => 'mock', 'erp.allow_mock_in_production' => false]);
        $this->artisan('dms:erp-sync --force')->assertFailed();
        $this->assertSame(0, ErpSyncRun::count());
    }

    public function test_scheduled_run_is_registered(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('dms:erp-sync')->assertSuccessful();
    }

    public function test_held_lock_skips_the_run(): void
    {
        $lock = Cache::lock('erp-sync:ERP-A', 60);
        $this->assertTrue($lock->get());
        $this->assertNull(app(ErpSyncRunner::class)->runScheduled());
        $lock->release();
        $this->assertNotNull(app(ErpSyncRunner::class)->runScheduled());
    }
}
