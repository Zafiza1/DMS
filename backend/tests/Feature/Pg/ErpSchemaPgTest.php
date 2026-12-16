<?php

namespace Tests\Feature\Pg;

use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\ErpFixtures;
use Tests\Support\PgTestCase;
use Tests\Support\SuspendsHardening;

/** T-043: PostgreSQL-only parts of migration 016 (types, named CHECKs, partial unique duplicate refusal, FK actions, down guard). */
#[Group('pgsql')]
#[Group('pg-owner')]
class ErpSchemaPgTest extends PgTestCase
{
    use DatabaseTransactions, ErpFixtures, SuspendsHardening;

    private const TABLES = ['erp_connections', 'erp_sync_runs', 'erp_sync_cursors', 'erp_sync_run_items', 'erp_sync_failures'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_160000_016_create_erp_tables.php');
    }

    /** Runs the statement in a savepoint so the aborted statement does not poison the test transaction. */
    private function assertSqlState(string $state, callable $statement, string $message): void
    {
        try {
            DB::transaction($statement);
            $this->fail($message);
        } catch (QueryException $e) {
            $this->assertSame($state, $e->errorInfo[0] ?? null, $message.': '.$e->getMessage());
        }
    }

    private function columns(string $table)
    {
        return collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n, column_default d
             from information_schema.columns where table_schema = 'public' and table_name = ?", [$table]
        ))->keyBy('column_name');
    }

    /** @return array<string,string> "table.column" => pg_constraint.confdeltype (a restrict, c cascade, n set null) */
    private function deleteActions(array $tables): array
    {
        $rows = DB::select(
            "select c.conrelid::regclass::text t, a.attname col, c.confdeltype d
             from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = any (c.conkey)
             where c.contype = 'f' and c.conrelid::regclass::text = any (?)", ['{'.implode(',', $tables).'}']
        );

        return collect($rows)->mapWithKeys(fn ($r) => ["{$r->t}.{$r->col}" => $r->d])->all();
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $c = $this->columns('erp_connections');
        $this->assertSame('uuid', $c['id']->data_type);
        $this->assertSame(40, (int) $c['system']->l);
        $this->assertSame(255, (int) $c['base_url']->l);
        $this->assertSame(10, (int) $c['auth_type']->l);
        $this->assertSame('text', $c['secret']->data_type);
        $this->assertSame('YES', $c['secret']->n);
        $this->assertSame('smallint', $c['interval_minutes']->data_type);
        $this->assertStringContainsString('15', $c['interval_minutes']->d);
        $this->assertSame('boolean', $c['is_active']->data_type);
        $this->assertSame('timestamp without time zone', $c['secret_changed_at']->data_type);

        $r = $this->columns('erp_sync_runs');
        $this->assertSame('uuid', $r['triggered_by']->data_type);
        $this->assertSame('YES', $r['triggered_by']->n);
        $this->assertSame(10, (int) $r['trigger']->l);
        $this->assertSame(10, (int) $r['status']->l);
        $this->assertSame('integer', $r['docs_read']->data_type);
        $this->assertSame(40, (int) $r['error_code']->l);
        $this->assertSame(255, (int) $r['error_message']->l);
        $this->assertSame('timestamp without time zone', $r['cursor_after']->data_type);

        $k = $this->columns('erp_sync_cursors');
        $this->assertSame(160, (int) $k['last_doc_key']->l);
        $this->assertSame('uuid', $k['owner_run_id']->data_type);

        $i = $this->columns('erp_sync_run_items');
        $this->assertSame('json', $i['field_names']->data_type);
        $this->assertSame('integer', $i['revision']->data_type);
        $this->assertSame(20, (int) $i['doc_type']->l);
        $this->assertSame(100, (int) $i['doc_no']->l);

        $f = $this->columns('erp_sync_failures');
        $this->assertSame('smallint', $f['consecutive_failures']->data_type);
        $this->assertSame(40, (int) $f['reason_code']->l);
    }

    public function test_named_checks_exist(): void
    {
        $names = collect(DB::select("select conname from pg_constraint where contype = 'c' and conrelid::regclass::text = any(?)", ['{'.implode(',', self::TABLES).'}']))->pluck('conname')->all();

        foreach ([
            'erp_connections_auth_type_check', 'erp_connections_interval_check', 'erp_sync_runs_trigger_check', 'erp_sync_runs_status_check',
            'erp_sync_runs_counts_check', 'erp_sync_run_items_outcome_check', 'erp_sync_failures_count_check',
        ] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_checks_reject_with_23514(): void
    {
        $this->erpConnection('ERP-A');
        $this->assertSqlState('23514', fn () => $this->erpConnection('ERP-X', ['auth_type' => 'basic']), 'auth_type');
        $this->assertSqlState('23514', fn () => $this->erpConnection('ERP-X', ['interval_minutes' => 4]), 'interval');
        $this->assertSqlState('23514', fn () => $this->erpRun('ERP-A', 'done'), 'status');
        $this->assertSqlState('23514', fn () => $this->erpRun('ERP-A', 'failed', ['trigger' => 'cron']), 'trigger');
        $this->assertSqlState('23514', fn () => $this->erpRun('ERP-A', 'failed', ['docs_warned' => -1]), 'counter');
        $this->assertSqlState('23514', fn () => $this->erpItem($this->erpRun('ERP-A')->id, ['outcome' => 'imported']), 'outcome');
        $this->assertSqlState('23514', fn () => $this->erpFailure('ERP-A', ['consecutive_failures' => 0]), 'failures');
    }

    public function test_uq_erp_run_active_is_a_partial_unique_index_and_refuses_a_duplicate_run(): void
    {
        $definition = DB::selectOne("select indexdef from pg_indexes where schemaname = 'public' and indexname = 'uq_erp_run_active'")->indexdef ?? '';
        $this->assertStringContainsString('UNIQUE INDEX', $definition);
        $this->assertStringContainsString('(system)', $definition);
        $this->assertStringContainsString("'queued'", $definition);
        $this->assertStringContainsString("'running'", $definition);

        $this->erpConnection('ERP-A');
        $this->erpConnection('ERP-B');
        $this->erpRun('ERP-A', 'queued');
        $this->assertSqlState('23505', fn () => $this->erpRun('ERP-A', 'queued'), 'second queued run');
        $this->assertSqlState('23505', fn () => $this->erpRun('ERP-A', 'running'), 'running next to queued');
        $this->erpRun('ERP-B', 'running');
        foreach (['succeeded', 'partial', 'failed', 'failed'] as $status) {
            $this->erpRun('ERP-A', $status);
        }
    }

    public function test_log_indexes_exist(): void
    {
        $defs = collect(DB::select("select indexname, indexdef from pg_indexes where schemaname = 'public' and tablename in ('erp_sync_runs','erp_sync_failures','erp_sync_run_items')"))->pluck('indexdef', 'indexname');

        $this->assertStringContainsString('(system, started_at DESC)', $defs['erp_sync_runs_system_started_at_index']);
        $this->assertStringContainsString('(status, finished_at)', $defs['erp_sync_runs_status_finished_at_index']);
        $this->assertStringContainsString('(quarantined_at)', $defs['erp_sync_failures_quarantined_at_index']);
        $this->assertStringContainsString('(run_id, outcome)', $defs['erp_sync_run_items_run_id_outcome_index']);
        $this->assertStringContainsString('(doc_type, doc_no, created_at)', $defs['erp_sync_run_items_doc_type_doc_no_created_at_index']);
    }

    public function test_foreign_key_delete_actions(): void
    {
        $actions = $this->deleteActions([...self::TABLES, 'request_warnings']);
        $expected = [
            'erp_connections.updated_by' => 'r',
            'erp_sync_runs.system' => 'r',
            'erp_sync_runs.triggered_by' => 'r',
            'erp_sync_cursors.system' => 'r',
            'erp_sync_cursors.owner_run_id' => 'n',
            'erp_sync_run_items.run_id' => 'r', // T-046 (021): RESTRICT, the append-only trigger must not fire from a cascade
            'erp_sync_run_items.distribution_request_id' => 'r', // T-046 (021)
            'erp_sync_failures.system' => 'r',
            'erp_sync_failures.last_run_id' => 'n',
            'erp_sync_failures.retried_by' => 'r',
        ];
        foreach ($expected as $column => $action) {
            $this->assertSame($action, $actions[$column] ?? null, $column);
        }
        $this->assertSame('n', $actions['request_warnings.raised_by_run_id'], 'DB 3.2: SET NULL');
        $this->assertSame(
            'request_warnings_raised_by_run_id_foreign',
            DB::selectOne("select conname from pg_constraint where contype = 'f' and conrelid = 'request_warnings'::regclass and confrelid = 'erp_sync_runs'::regclass")->conname
        );
    }

    public function test_every_attribution_fk_to_users_is_restrict(): void
    {
        $rows = DB::select(
            "select c.conrelid::regclass::text t, a.attname col, c.confdeltype d from pg_constraint c
             join pg_attribute a on a.attrelid = c.conrelid and a.attnum = any (c.conkey)
             where c.contype = 'f' and c.confrelid = 'users'::regclass and c.conrelid::regclass::text = any (?)", ['{'.implode(',', self::TABLES).'}']
        );
        $this->assertCount(3, $rows);
        foreach ($rows as $row) {
            $this->assertSame('r', $row->d, "{$row->t}.{$row->col}");
        }
    }

    public function test_foreign_keys_behave(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $this->erpConnection('ERP-A');
        $run = $this->erpRun('ERP-A', 'running');
        $this->assertSqlState('23503', fn () => $this->erpRun('ERP-NONE'), 'unknown system');
        $this->assertSqlState('23503', fn () => DB::table('erp_connections')->where('system', 'ERP-A')->delete(), 'connection with runs');

        $this->erpCursor('ERP-A', $run->id);
        $request = DistributionRequest::factory()->create();
        $this->erpItem($run->id, ['distribution_request_id' => $request->id]);
        $warning = (string) Str::uuid();
        DB::table('request_warnings')->insert(['id' => $warning, 'distribution_request_id' => $request->id, 'code' => 'ERP_REVISION_AVAILABLE', 'severity' => 'warning', 'status' => 'open', 'raised_by_run_id' => $run->id, 'raised_at' => now()]);
        $this->assertSqlState('23503', fn () => DB::table('request_warnings')->insert(['id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'code' => 'OTHER', 'severity' => 'warning', 'status' => 'open', 'raised_by_run_id' => (string) Str::uuid(), 'raised_at' => now()]), 'warning raised by an unknown run');

        DB::table('erp_sync_runs')->where('id', $run->id)->delete();
        $this->assertNull(DB::table('erp_sync_cursors')->where('system', 'ERP-A')->value('owner_run_id'));
        $this->assertNull(DB::table('request_warnings')->where('id', $warning)->value('raised_by_run_id'));
        $this->assertSame(0, DB::table('erp_sync_run_items')->count());
    }

    public function test_down_refuses_with_data_and_changes_nothing(): void
    {
        $this->erpConnection('ERP-A');
        $this->erpRun('ERP-A', 'failed');

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while ERP rows exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('016 down refused', $e->getMessage());
        }
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertSame(1, DB::table('erp_sync_runs')->count());
        $this->assertSame(1, DB::selectOne("select count(*) c from pg_constraint where conname = 'request_warnings_raised_by_run_id_foreign'")->c);
    }

    public function test_down_and_up_again_on_an_empty_schema(): void
    {
        $this->migration()->down();
        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertSame(0, DB::selectOne("select count(*) c from pg_constraint where conname = 'request_warnings_raised_by_run_id_foreign'")->c);

        $this->migration()->up();
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $this->assertSame(1, DB::selectOne("select count(*) c from pg_constraint where conname = 'request_warnings_raised_by_run_id_foreign'")->c);
    }
}
