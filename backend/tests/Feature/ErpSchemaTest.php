<?php

namespace Tests\Feature;

use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use App\Support\Database\SqliteTableRebuilder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\ErpFixtures;
use Tests\Support\SuspendsHardening;
use Tests\TestCase;

/** T-043: migration 016, ERP adapter tables (DATABASE-SCHEMA section 7, ADR-0005), both engines. */
#[Group('pg-owner')]
class ErpSchemaTest extends TestCase
{
    use ErpFixtures, RefreshDatabase, SuspendsHardening;

    private const TABLES = ['erp_connections', 'erp_sync_runs', 'erp_sync_cursors', 'erp_sync_run_items', 'erp_sync_failures'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_160000_016_create_erp_tables.php');
    }

    /** Savepoint: after an expected SQL error PostgreSQL aborts the surrounding test transaction. */
    private function assertRejected(callable $fn, string $message): void
    {
        try {
            DB::transaction($fn);
            $this->fail($message);
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    private function warning(?string $runId): string
    {
        $id = (string) Str::uuid();
        $request = DB::table('distribution_requests')->value('id') ?? DistributionRequest::factory()->create()->id;
        DB::table('request_warnings')->insert([
            'id' => $id, 'distribution_request_id' => $request, 'code' => 'ERP_REVISION_AVAILABLE', 'severity' => 'warning',
            'status' => 'open', 'raised_by_run_id' => $runId, 'raised_at' => now(),
        ]);

        return $id;
    }

    public function test_all_tables_exist(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_one_active_run(): void
    {
        $this->erpConnection('ERP-A');
        $this->erpConnection('ERP-B');

        $first = $this->erpRun('ERP-A', 'queued');
        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'queued'), 'second queued run');
        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'running'), 'running next to queued');

        // Another system, and any number of finished runs, are not limited.
        $this->erpRun('ERP-B', 'running');
        foreach (['succeeded', 'partial', 'failed', 'succeeded'] as $status) {
            $this->erpRun('ERP-A', $status);
        }

        // Closing the active run frees the slot; a running one blocks again.
        $first->forceFill(['status' => 'failed', 'error_code' => 'RUN_ABANDONED'])->save();
        $this->erpRun('ERP-A', 'running');
        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'queued'), 'queued next to running');
        $this->assertSame(2, ErpSyncRun::active()->count());
    }

    public function test_active_run_index_is_partial_unique(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('The index definition is asserted by the PostgreSQL test.');
        }
        $sql = DB::selectOne("select sql from sqlite_master where name = 'uq_erp_run_active'")->sql;
        $this->assertStringContainsString('UNIQUE', $sql);
        $this->assertStringContainsString("status IN ('queued','running')", $sql);
    }

    public function test_cursor_owner_set_null(): void
    {
        $this->erpConnection('ERP-A');
        $run = $this->erpRun('ERP-A', 'running');
        $this->erpCursor('ERP-A', $run->id);
        $this->assertSame($run->id, DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('owner_run_id'));

        DB::table('erp_sync_runs')->where('id', $run->id)->delete();

        $this->assertSame(1, DB::table('erp_sync_cursors')->count(), 'the cursor survives the run');
        $this->assertNull(DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('owner_run_id'));
    }

    public function test_cursor_is_one_row_per_known_system(): void
    {
        $this->erpConnection('ERP-A');
        $this->erpCursor('ERP-A', null);

        $this->assertRejected(fn () => $this->erpCursor('ERP-A', null), 'second cursor for a system');
        $this->assertRejected(fn () => $this->erpCursor('ERP-UNKNOWN', null), 'cursor of an unknown system');
    }

    public function test_connection_rules(): void
    {
        $this->erpConnection('ERP-A');
        $this->assertRejected(fn () => $this->erpConnection('ERP-A'), 'duplicate system');
        $this->assertRejected(fn () => $this->erpConnection('ERP-X', ['auth_type' => 'basic']), 'auth type');
        $this->assertRejected(fn () => $this->erpConnection('ERP-X', ['interval_minutes' => 4]), 'interval below 5');
        $this->assertSame(5, $this->erpConnection('ERP-Y', ['interval_minutes' => 5])->interval_minutes);
        $this->assertSame('bearer', $this->erpConnection('ERP-Z', ['auth_type' => 'bearer'])->auth_type);
    }

    public function test_connection_defaults(): void
    {
        DB::table('erp_connections')->insert(['id' => $id = (string) Str::uuid(), 'system' => 'ERP-D', 'base_url' => 'https://erp.example.test', 'auth_type' => 'bearer']);
        $row = DB::table('erp_connections')->where('id', $id)->first();

        $this->assertEquals(15, $row->interval_minutes);
        $this->assertEquals(0, $row->is_active, 'no scheduled run until an admin activates the connection');
        $this->assertNull($row->secret);
        $this->assertNotNull($row->created_at);
    }

    public function test_secret_is_ciphertext_and_never_serialised(): void
    {
        $plain = 'sk-live-PLAINTEXT-MARKER-0123456789';
        $connection = $this->erpConnection('ERP-A');
        $connection->forceFill(['secret' => $plain, 'secret_changed_at' => now()])->save();

        $raw = (string) DB::table('erp_connections')->where('id', $connection->id)->value('secret');
        $this->assertNotSame($plain, $raw);
        $this->assertStringNotContainsString($plain, $raw);
        $this->assertGreaterThan(100, strlen($raw), 'ciphertext with IV and MAC');

        $fresh = ErpConnection::find($connection->id);
        $this->assertSame($plain, $fresh->secret, 'the cast decrypts');
        $this->assertTrue($fresh->hasSecret());
        $this->assertArrayNotHasKey('secret', $fresh->toArray());
        $this->assertStringNotContainsString($plain, $fresh->toJson());
        $this->assertStringNotContainsString($raw, $fresh->toJson());
        $this->assertFalse($this->erpConnection('ERP-B')->hasSecret());
    }

    public function test_guarded_columns_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        ErpConnection::create(['system' => 'ERP-M', 'base_url' => 'https://erp.example.test', 'auth_type' => 'bearer', 'secret' => 'x']);
    }

    public function test_runs_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        ErpSyncRun::create(['system' => 'ERP-A', 'status' => 'succeeded']);
    }

    public function test_run_checks_and_foreign_keys(): void
    {
        $this->erpConnection('ERP-A');

        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'done'), 'status');
        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'failed', ['trigger' => 'cron']), 'trigger');
        $this->assertRejected(fn () => $this->erpRun('ERP-A', 'failed', ['docs_failed' => -1]), 'negative counter');
        $this->assertRejected(fn () => $this->erpRun('ERP-NONE', 'failed'), 'unknown system');

        $run = $this->erpRun('ERP-A', 'succeeded', ['docs_read' => 3]);
        $this->assertSame(0, $run->fresh()->docs_created, 'counters default to 0');
        $this->assertNull($run->triggered_by);

        $user = User::factory()->create();
        $manual = $this->erpRun('ERP-A', 'failed', ['trigger' => 'manual', 'triggered_by' => $user->id]);
        $this->assertTrue($manual->triggeredBy->is($user));
        $this->assertRejected(fn () => DB::table('users')->where('id', $user->id)->delete(), 'attribution is RESTRICT');
        $this->assertRejected(fn () => DB::table('erp_connections')->where('system', 'ERP-A')->delete(), 'a connection with runs');
    }

    public function test_items_cascade_with_the_run_and_keep_the_request_link_optional(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $this->erpConnection('ERP-A');
        $run = $this->erpRun('ERP-A');
        $request = DistributionRequest::factory()->create();

        $item = $this->erpItem($run->id, ['outcome' => 'warning', 'reason_code' => 'STALE_REVISION', 'field_names' => ['weight'], 'distribution_request_id' => $request->id, 'revision' => 2]);
        $this->assertSame(['weight'], $item->fresh()->field_names);
        $this->assertNull($item->updated_at);
        $this->assertRejected(fn () => $this->erpItem($run->id, ['outcome' => 'imported']), 'outcome');

        DB::table('erp_sync_runs')->where('id', $run->id)->delete();
        $this->assertSame(0, DB::table('erp_sync_run_items')->count());
    }

    public function test_failures_are_unique_per_document(): void
    {
        $this->erpConnection('ERP-A');
        $this->erpConnection('ERP-B');
        $run = $this->erpRun('ERP-A');

        $this->erpFailure('ERP-A', ['last_run_id' => $run->id]);
        $this->erpFailure('ERP-B');
        $this->erpFailure('ERP-A', ['doc_no' => 'SO-2']);
        $this->assertRejected(fn () => $this->erpFailure('ERP-A'), 'same document twice');
        $this->assertRejected(fn () => $this->erpFailure('ERP-A', ['doc_no' => 'SO-3', 'consecutive_failures' => 0]), 'zero failures');

        DB::table('erp_sync_runs')->where('id', $run->id)->delete();
        $this->assertNull(DB::table('erp_sync_failures')->where('system', 'ERP-A')->where('doc_no', 'SO-1')->value('last_run_id'));
    }

    public function test_request_warning_fk_to_runs_is_set_null(): void
    {
        $this->erpConnection('ERP-A');
        $run = $this->erpRun('ERP-A');

        $warning = $this->warning($run->id);
        $this->assertRejected(fn () => $this->warning((string) Str::uuid()), 'warning raised by an unknown run');

        DB::table('erp_sync_runs')->where('id', $run->id)->delete();
        $this->assertNull(DB::table('request_warnings')->where('id', $warning)->value('raised_by_run_id'));
        $this->assertSame(1, DB::table('request_warnings')->where('id', $warning)->count(), 'the warning outlives the pruned run');
    }

    public function test_sqlite_rebuild_of_request_warnings_keeps_checks_and_indexes(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite rebuild only.');
        }

        $this->assertRejected(fn () => DB::table('request_warnings')->insert([
            'id' => (string) Str::uuid(), 'distribution_request_id' => DistributionRequest::factory()->create()->id,
            'code' => 'X', 'severity' => 'fatal', 'status' => 'open', 'raised_at' => now(),
        ]), 'severity CHECK survives the rebuild');

        $indexes = collect(DB::select("select name from sqlite_master where type = 'index' and tbl_name = 'request_warnings' and sql is not null"))->pluck('name')->all();
        $this->assertContains('uq_rw_open', $indexes);
        $this->assertContains('idx_rw_feed', $indexes);
    }

    public function test_down_refuses_while_any_table_has_rows(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        foreach ([
            'erp_connections' => fn () => $this->erpConnection('ERP-A'),
            'erp_sync_runs' => function () {
                $this->erpConnection('ERP-A');
                $this->erpRun('ERP-A');
            },
            'erp_sync_cursors' => function () {
                $this->erpConnection('ERP-A');
                $this->erpCursor('ERP-A', null);
            },
            'erp_sync_run_items' => function () {
                $this->erpConnection('ERP-A');
                $this->erpItem($this->erpRun('ERP-A')->id);
            },
            'erp_sync_failures' => function () {
                $this->erpConnection('ERP-A');
                $this->erpFailure('ERP-A');
            },
        ] as $table => $make) {
            $make();
            try {
                $this->migration()->down();
                $this->fail("down() must refuse while $table has rows");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('016 down refused', $e->getMessage());
            }
            foreach (self::TABLES as $t) {
                $this->assertTrue(Schema::hasTable($t), "$t untouched after a refusal");
            }
            foreach (['erp_sync_run_items', 'erp_sync_failures', 'erp_sync_cursors', 'erp_sync_runs', 'erp_connections'] as $t) {
                DB::table($t)->delete();
            }
        }
    }

    public function test_down_and_up_again_restore_the_request_warning_foreign_key(): void
    {
        $this->migration()->down();
        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "$table dropped");
        }
        $this->assertTrue(Schema::hasTable('request_warnings'));
        $this->warning((string) Str::uuid()); // no FK any more: the column is a plain uuid again, as 014 left it

        DB::table('request_warnings')->delete();
        $this->migration()->up();
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "$table recreated");
        }
        $this->assertRejected(fn () => $this->warning((string) Str::uuid()), 'FK is back');
    }

    public function test_every_counter_check_rejects_a_negative_value(): void
    {
        $this->erpConnection('ERP-A');
        foreach (['docs_read', 'docs_created', 'docs_updated', 'docs_skipped', 'docs_failed', 'docs_warned'] as $column) {
            $this->assertRejected(fn () => $this->erpRun('ERP-A', 'failed', [$column => -1]), $column);
            $this->assertSame(0, $this->erpRun('ERP-A', 'failed', [$column => 0])->fresh()->{$column});
        }
    }

    public function test_failure_unique_key_includes_doc_type(): void
    {
        $this->erpConnection('ERP-A');
        $this->erpFailure('ERP-A', ['doc_type' => 'SO']);
        $this->erpFailure('ERP-A', ['doc_type' => 'PO']);
        $this->assertRejected(fn () => $this->erpFailure('ERP-A', ['doc_type' => 'PO']), 'same type, system and number');
    }

    public function test_failure_survives_its_last_run(): void
    {
        $this->erpConnection('ERP-A');
        $run = $this->erpRun('ERP-A');
        $failure = $this->erpFailure('ERP-A', ['last_run_id' => $run->id]);
        DB::table('erp_sync_runs')->where('id', $run->id)->delete();
        $this->assertSame(1, DB::table('erp_sync_failures')->where('id', $failure->id)->count());
        $this->assertNull(DB::table('erp_sync_failures')->where('id', $failure->id)->value('last_run_id'));
    }

    public function test_item_request_link_is_set_null_when_the_request_goes(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $this->erpConnection('ERP-A');
        $request = DistributionRequest::factory()->create();
        $item = $this->erpItem($this->erpRun('ERP-A')->id, ['distribution_request_id' => $request->id]);
        DB::table('distribution_requests')->where('id', $request->id)->delete();
        $this->assertNull(DB::table('erp_sync_run_items')->where('id', $item->id)->value('distribution_request_id'));
        $this->assertSame(1, DB::table('erp_sync_run_items')->count());
    }

    public function test_sqlite_rebuild_keeps_rows_byte_equal_both_ways(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite rebuild only.');
        }
        $this->migration()->down();
        $request = DistributionRequest::factory()->create();
        foreach ([1, 2, 3] as $n) {
            DB::table('request_warnings')->insert([
                'id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'code' => "C$n", 'severity' => 'info',
                'data' => '{"n":'.$n.'}', 'status' => 'open', 'raised_by_run_id' => null, 'raised_at' => '2026-12-01 10:00:0'.$n,
            ]);
        }
        $before = DB::table('request_warnings')->orderBy('code')->get()->map(fn ($r) => (array) $r)->all();

        $this->migration()->up();
        $this->assertSame($before, DB::table('request_warnings')->orderBy('code')->get()->map(fn ($r) => (array) $r)->all());
        $this->assertSame([], DB::select('pragma foreign_key_check'));

        $this->migration()->down();
        $this->assertSame($before, DB::table('request_warnings')->orderBy('code')->get()->map(fn ($r) => (array) $r)->all());
        $this->assertSame([], DB::select('pragma foreign_key_check'));
        $this->migration()->up();
    }

    public function test_sqlite_rebuild_failure_leaves_no_partial_state_and_a_rerun_works(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite rebuild only.');
        }
        $ddl = DB::selectOne("select sql from sqlite_master where name = 'request_warnings'")->sql;
        DB::statement('create trigger t_block after delete on request_warnings begin select 1; end');
        try {
            SqliteTableRebuilder::setColumnReference('request_warnings', 'raised_by_run_id', null);
            $this->fail('a table with triggers must be refused');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('triggers', $e->getMessage());
        }
        DB::statement('drop trigger t_block');

        // Fail mid-way: a column that is not in the DDL is refused before any write; a stale rebuild table is cleaned up.
        DB::statement('create table request_warnings__rebuild (x integer)');
        try {
            SqliteTableRebuilder::setColumnReference('request_warnings', 'no_such_column', null);
            $this->fail('unknown column');
        } catch (RuntimeException) {
            $this->assertSame($ddl, DB::selectOne("select sql from sqlite_master where name = 'request_warnings'")->sql);
        }
        SqliteTableRebuilder::setColumnReference('request_warnings', 'raised_by_run_id', 'references "erp_sync_runs"("id") on delete set null');
        $this->assertNull(DB::selectOne("select 1 x from sqlite_master where name = 'request_warnings__rebuild'"));
        $this->assertSame($ddl, DB::selectOne("select sql from sqlite_master where name = 'request_warnings'")->sql);
    }
}
