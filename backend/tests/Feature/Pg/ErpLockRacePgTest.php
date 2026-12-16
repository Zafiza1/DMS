<?php

namespace Tests\Feature\Pg;

use App\Domain\Integrations\Erp\Sync\ErpRunRegistry;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ErpSyncFixtures;
use Tests\Support\PgTestCase;

/**
 * T-072 QA review F1: the run registry's guarantees with a second, real PostgreSQL connection.
 *
 * (a) `enqueue()`, `start()` and `rewind()` take the cursor row lock: while another connection holds it, each call waits
 *     (here: hits `lock_timeout`, SQLSTATE 55P03) instead of deciding on its own. Removing `lockForUpdate()` makes the
 *     calls go through and this test fails.
 * (b) The backstop when the lock is lost: `uq_erp_run_active` refuses a second queued/running run of one system (23505).
 */
#[Group('pgsql')]
class ErpLockRacePgTest extends PgTestCase
{
    use DatabaseTransactions, ErpSyncFixtures;

    private const SYSTEM = 'ERP-RACE';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpErp();
        // Committed by the owner connection, so the holder below can lock a row the application connection also sees.
        $owner = DB::connection('pgsql_owner');
        $owner->table('erp_connections')->insertOrIgnore(['id' => (string) Str::uuid(), 'system' => self::SYSTEM, 'base_url' => 'https://erp-race.example.test', 'auth_type' => 'api_key',
            'is_active' => false, 'interval_minutes' => 15, 'created_at' => now(), 'updated_at' => now()]);
        $owner->table('erp_sync_cursors')->insertOrIgnore(['system' => self::SYSTEM, 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        // PgTestCase skips in setUp off PostgreSQL; PHPUnit still runs tearDown, so do not touch the owner connection.
        if (DB::connection()->getDriverName() !== 'pgsql') {
            parent::tearDown();

            return;
        }
        $owner = DB::connection('pgsql_owner');
        if ($owner->transactionLevel() > 0) {
            $owner->rollBack();
        }
        // Roll back the test transaction first: its run rows hold FK locks on the rows deleted below, and the owner
        // delete would wait forever on a transaction of this same process (PostgreSQL cannot see that deadlock).
        // DatabaseTransactions' own rollback is then a no-op.
        $default = DB::connection();
        while ($default->transactionLevel() > 0) {
            $default->rollBack();
        }
        $owner->table('erp_sync_cursors')->where('system', self::SYSTEM)->delete();
        $owner->table('erp_connections')->where('system', self::SYSTEM)->delete();
        parent::tearDown();
    }

    public function test_enqueue_start_and_rewind_wait_for_the_cursor_row_lock(): void
    {
        $registry = app(ErpRunRegistry::class);
        $userId = (string) User::factory()->create()->id;
        $calls = [
            'enqueue' => fn () => $registry->enqueue(self::SYSTEM, $userId),
            'start' => fn () => $registry->start(self::SYSTEM, 'scheduled'),
            'rewind' => fn () => $registry->rewind(self::SYSTEM, null),
        ];

        $holder = DB::connection('pgsql_owner');
        $holder->beginTransaction();
        $holder->selectOne('select system from erp_sync_cursors where system = ? for update', [self::SYSTEM]);
        DB::statement("SET lock_timeout = '300ms'");
        try {
            foreach ($calls as $name => $call) {
                // Laravel leaves a nested transaction's savepoint in place on a lock timeout (a concurrency error is
                // handed to the outer transaction), so the test's own savepoint keeps its transaction usable.
                DB::statement('SAVEPOINT erp_race');
                try {
                    $call();
                    $this->fail("{$name}() did not wait for the cursor row lock held by another connection");
                } catch (QueryException $e) {
                    DB::statement('ROLLBACK TO SAVEPOINT erp_race');
                    $this->assertSame('55P03', $e->getCode(), "{$name}(): ".$e->getMessage());
                }
            }
        } finally {
            DB::statement('SET lock_timeout = 0');
            $holder->rollBack();
        }

        $this->assertSame(0, ErpSyncRun::query()->where('system', self::SYSTEM)->count(), 'nothing was written while the lock was held');

        // Released: the same call now goes through.
        $this->assertSame(ErpSyncRun::STATUS_QUEUED, $registry->enqueue(self::SYSTEM, $userId)->status);
    }

    public function test_the_partial_unique_index_refuses_a_second_active_run(): void
    {
        $userId = (string) User::factory()->create()->id;
        $row = fn (string $status) => ['system' => self::SYSTEM, 'trigger' => 'manual', 'triggered_by' => $userId, 'status' => $status, 'queued_at' => now()];
        ErpSyncRun::forceCreate($row(ErpSyncRun::STATUS_RUNNING) + ['started_at' => now(), 'heartbeat_at' => now()]);

        $this->expectException(UniqueConstraintViolationException::class);
        try {
            DB::transaction(fn () => ErpSyncRun::forceCreate($row(ErpSyncRun::STATUS_QUEUED)));
        } finally {
            $this->assertSame(1, ErpSyncRun::active()->where('system', self::SYSTEM)->count());
        }
    }
}
