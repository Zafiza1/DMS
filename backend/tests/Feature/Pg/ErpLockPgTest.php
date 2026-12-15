<?php

namespace Tests\Feature\Pg;

use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Erp\Sync\ErpRunRegistry;
use App\Domain\Integrations\Erp\Sync\ErpSyncRunner;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\PgTestCase;

/** T-072 on PostgreSQL: a scheduled and a manual run never overlap (cache lock, then row lock and partial unique index). */
#[Group('pgsql')]
class ErpLockPgTest extends PgTestCase
{
    use DatabaseTransactions, ErpSyncFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
    }

    public function test_scheduled_and_manual_do_not_overlap(): void
    {
        $registry = app(ErpRunRegistry::class);
        $manual = $registry->enqueue('ERP-A', (string) User::factory()->create()->id);

        // A scheduled run while a manual one is queued is refused by the registry, inside the cache lock.
        $this->assertNull(app(ErpSyncRunner::class)->runScheduled());
        $this->assertSame(1, ErpSyncRun::active()->count());

        // The cache lock itself: a held lock skips the other entry point.
        $lock = Cache::lock('erp-sync:ERP-A', 60);
        $this->assertTrue($lock->get());
        $this->assertNull(app(ErpSyncRunner::class)->runQueued($manual->id, (string) $manual->triggered_by));
        $lock->release();

        // The database backstop alone (lock lost): a second active row is a unique violation, enqueue answers in-progress.
        $this->expectException(ErpSyncInProgress::class);
        try {
            $registry->enqueue('ERP-A', (string) $manual->triggered_by);
        } finally {
            $this->assertSame(1, DB::table('erp_sync_runs')->whereIn('status', ['queued', 'running'])->count());
        }
    }

    public function test_the_queued_run_is_promoted_and_runs_once(): void
    {
        $user = User::factory()->create();
        $queued = app(ErpRunRegistry::class)->enqueue('ERP-A', (string) $user->id);

        $run = app(ErpSyncRunner::class)->runQueued($queued->id, (string) $user->id);

        $this->assertSame($queued->id, $run->id);
        $this->assertSame('manual', $run->trigger);
        $this->assertContains($run->status, ['succeeded', 'partial']);
        $this->assertSame(1, ErpSyncRun::count());
    }
}
