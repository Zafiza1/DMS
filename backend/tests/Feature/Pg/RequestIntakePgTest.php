<?php

namespace Tests\Feature\Pg;

use App\Console\Commands\Migration015Rollback;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;

/** T-042: PostgreSQL-only parts of migrations 014 and 015 (types, named CHECKs, partial unique indexes, FKs, locking path, DDL round trip). */
#[Group('pgsql')]
class RequestIntakePgTest extends PgTestCase
{
    use DatabaseTransactions;

    private const CHECKS = ['source_check', 'channel_check', 'entered_by_check', 'erp_key_check', 'erp_no_author_check', 'manual_no_erp_check', 'erp_revision_check', 'urgent_reason_length'];

    private function schema014(): object
    {
        return require database_path('migrations/2026_12_05_140000_014_request_intake_columns.php');
    }

    private function data015(): object
    {
        return require database_path('migrations/2026_12_05_150000_015_request_data_migration.php');
    }

    private function row(array $override = []): array
    {
        return array_merge([
            'id' => (string) Str::uuid(), 'code' => 'DR-'.Str::random(12),
            'request_type_id' => RequestType::firstOrCreate(['code' => 'DLV'], ['name' => 'Sales Delivery', 'requires_business_ref' => true])->id,
            'priority' => 'normal', 'status' => 'draft', 'source' => 'erp', 'entered_by' => null,
            'erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-'.Str::random(8), 'erp_revision' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ], $override);
    }

    private function manual(array $override = []): array
    {
        return $this->row(array_merge(
            ['source' => 'manual', 'entered_by' => User::factory()->create()->id, 'erp_system' => null, 'erp_doc_type' => null, 'erp_doc_no' => null, 'erp_revision' => null],
            $override
        ));
    }

    /** One statement in a savepoint: an expected constraint error aborts the PostgreSQL transaction otherwise. */
    private function assertRejected(callable $statement, string $sqlState): void
    {
        try {
            DB::transaction($statement);
            $this->fail('the statement should have been rejected with '.$sqlState);
        } catch (QueryException $e) {
            $this->assertSame($sqlState, $e->errorInfo[0] ?? null, $e->getMessage());
        }
    }

    private function legacy(array $attributes): string
    {
        return DistributionRequest::factory()->create($attributes + ['status' => 'validated'])->id;
    }

    private function live(string $name): int
    {
        return (int) DB::selectOne('select count(*) c from pg_constraint where conname = ?', [$name])->c;
    }

    public function test_column_types_and_nullability(): void
    {
        $columns = collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n, column_default d from information_schema.columns where table_schema = 'public' and table_name = 'distribution_requests'"
        ))->keyBy('column_name');

        $this->assertSame([500, 'YES'], [$columns['urgent_reason']->l, $columns['urgent_reason']->n]);
        $this->assertSame([10, 'NO'], [$columns['source']->l, $columns['source']->n]);
        $this->assertSame('character', $columns['erp_payload_hash']->data_type);
        $this->assertSame(64, $columns['erp_payload_hash']->l);
        $this->assertSame('integer', $columns['erp_revision']->data_type);
        $this->assertSame('json', $columns['erp_snapshot']->data_type);
        $this->assertSame('uuid', $columns['entered_by']->data_type);
        $this->assertSame('uuid', $columns['completed_by']->data_type);
        $this->assertSame('uuid', $columns['submitted_by']->data_type);
        $this->assertSame('YES', $columns['requester_user_id']->n);
        $this->assertSame('YES', $columns['department_id']->n);
        $this->assertStringContainsString("'draft'", $columns['status']->d);
        $this->assertStringContainsString("'manual'", $columns['source']->d);

        $warnings = collect(DB::select("select column_name, data_type, is_nullable n from information_schema.columns where table_schema = 'public' and table_name = 'request_warnings'"))->keyBy('column_name');
        $this->assertSame('uuid', $warnings['raised_by_run_id']->data_type);
        $this->assertSame('YES', $warnings['raised_by_run_id']->n);
        $this->assertSame('json', $warnings['data']->data_type);
        $this->assertSame('request_attachments', DB::selectOne("select table_name from information_schema.columns where table_name = 'request_attachments' and column_name = 'purpose'")->table_name);
    }

    public function test_named_checks_exist(): void
    {
        foreach (self::CHECKS as $suffix) {
            $this->assertSame(1, $this->live("distribution_requests_{$suffix}"), $suffix);
        }
        foreach (['request_attachments_purpose_check', 'request_warnings_severity_check', 'request_warnings_status_check'] as $name) {
            $this->assertSame(1, $this->live($name), $name);
        }
    }

    public function test_entered_by_is_required_for_manual_rows_only(): void
    {
        DB::table('distribution_requests')->insert($this->row()); // ERP: NULL entered_by is allowed
        DB::table('distribution_requests')->insert($this->manual());
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['entered_by' => null])), '23514');
        $this->assertSame(2, DB::table('distribution_requests')->count());
    }

    public function test_erp_rows_need_the_whole_key(): void
    {
        foreach (['erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_revision'] as $column) {
            $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->row([$column => null])), '23514');
        }
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->row(['erp_revision' => -1])), '23514');
        DB::table('distribution_requests')->insert($this->row(['erp_revision' => 0]));
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['erp_revision' => -5])), '23514');
        $this->assertSame(1, DB::table('distribution_requests')->count());
    }

    public function test_source_discriminator_holds_in_both_directions(): void
    {
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->row(['entered_by' => User::factory()->create()->id])), '23514');
        foreach (['erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-1', 'erp_revision' => 0, 'erp_payload_hash' => str_repeat('a', 64)] as $column => $value) {
            $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual([$column => $value])), '23514');
        }
        DB::table('distribution_requests')->insert($this->row(['completed_by' => User::factory()->create()->id])); // completion uses completed_by
        DB::table('distribution_requests')->insert($this->manual(['erp_doc_no_display' => null]));
        $this->assertSame(2, DB::table('distribution_requests')->count());
    }

    public function test_urgent_reason_length_check(): void
    {
        $ok = fn (?string $reason) => DB::table('distribution_requests')->insert($this->manual(['urgent_reason' => $reason]));

        $ok(null);
        $ok('0123456789');
        $ok(str_repeat('a', 500));
        $ok(str_repeat('é', 500));
        $ok('  padded but long enough  ');
        $this->assertRejected(fn () => $ok('012345678'), '23514');
        $this->assertRejected(fn () => $ok('          abc          '), '23514'); // btrim: 3 characters
        $this->assertRejected(fn () => $ok(''), '23514');
        $this->assertRejected(fn () => $ok(str_repeat('a', 501)), '22001'); // varchar(500)
        $this->assertSame(5, DB::table('distribution_requests')->count());
    }

    #[Group('pg-owner')]
    public function test_value_sets_fk_and_status_default(): void
    {
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['source' => 'sap'])), '23514');
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['channel' => 'fax'])), '23514');
        DB::table('distribution_requests')->insert($this->manual(['channel' => 'whatsapp']));
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->manual(['completed_by' => (string) Str::uuid()])), '23503');

        $author = User::factory()->create();
        DB::table('distribution_requests')->insert($this->manual(['entered_by' => $author->id, 'submitted_by' => $author->id, 'completed_by' => $author->id]));
        $this->assertRejected(fn () => DB::table('users')->where('id', $author->id)->delete(), '23503');

        $raw = $this->manual();
        unset($raw['status']);
        DB::table('distribution_requests')->insert($raw);
        $this->assertSame('draft', DB::table('distribution_requests')->where('id', $raw['id'])->value('status'));
    }

    public function test_erp_key_partial_unique_index(): void
    {
        $def = DB::selectOne("select indexdef from pg_indexes where indexname = 'uq_dr_erp_key'")->indexdef;
        $this->assertStringContainsString('UNIQUE', $def);
        $this->assertStringContainsString('(erp_system, erp_doc_type, erp_doc_no)', $def);
        $this->assertMatchesRegularExpression("/WHERE \(?\(?source\)?::text = 'erp'/", $def);

        $first = $this->row(['erp_doc_no' => 'SO-1']);
        DB::table('distribution_requests')->insert($first);
        $this->assertRejected(fn () => DB::table('distribution_requests')->insert($this->row(['erp_doc_no' => 'SO-1'])), '23505');
        DB::table('distribution_requests')->insert($this->row(['erp_doc_no' => 'SO-2']));
        DB::table('distribution_requests')->insert($this->row(['erp_doc_no' => 'SO-1', 'erp_doc_type' => 'PO']));
        DB::table('distribution_requests')->insert($this->row(['erp_doc_no' => 'SO-1', 'erp_system' => 'ORACLE']));
        // Manual rows never take part (and may not carry an ERP key at all, see the discriminator test).
        DB::table('distribution_requests')->insert($this->manual());
        DB::table('distribution_requests')->insert($this->manual());
        $this->assertSame(6, DB::table('distribution_requests')->count());

        // The same key as an upsert target is what the ERP pull will use (T-057): it must be a usable conflict arbiter.
        $inserted = DB::affectingStatement(
            "insert into distribution_requests (id, code, request_type_id, priority, status, source, erp_system, erp_doc_type, erp_doc_no, erp_revision, created_at, updated_at) values (?, ?, ?, 'normal', 'draft', 'erp', 'SAP', 'SO', 'SO-1', 0, now(), now()) on conflict (erp_system, erp_doc_type, erp_doc_no) where source = 'erp' do nothing",
            [(string) Str::uuid(), 'DR-'.Str::random(12), $first['request_type_id']]
        );
        $this->assertSame(0, $inserted);
    }

    #[Group('pg-owner')]

    public function test_warnings_partial_unique_checks_and_fk(): void
    {
        $request = DistributionRequest::factory()->create();
        $warning = fn (array $o = []) => $o + [
            'id' => (string) Str::uuid(), 'distribution_request_id' => $request->id, 'code' => 'ERP_NEEDS_COMPLETION',
            'severity' => 'warning', 'status' => 'open', 'raised_at' => now(),
        ];

        DB::table('request_warnings')->insert($warning());
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning()), '23505');
        DB::table('request_warnings')->insert($warning(['status' => 'resolved']));
        DB::table('request_warnings')->insert($warning(['code' => 'OTHER']));
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'A', 'severity' => 'fatal'])), '23514');
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'B', 'status' => 'closed'])), '23514');
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'C', 'distribution_request_id' => (string) Str::uuid()])), '23503');
        $this->assertRejected(fn () => DB::table('request_warnings')->insert($warning(['code' => 'D', 'acknowledged_by' => (string) Str::uuid()])), '23503');
        $this->assertStringContainsString("WHERE ((status)::text = 'open'::text)", DB::selectOne("select indexdef from pg_indexes where indexname = 'uq_rw_open'")->indexdef);

        $request->delete();
        $this->assertSame(0, DB::table('request_warnings')->count());
    }

    public function test_attachment_purpose_check(): void
    {
        $request = DistributionRequest::factory()->create();
        $base = ['distribution_request_id' => $request->id, 'file_path' => 'x', 'mime' => 'application/pdf', 'size_bytes' => 1, 'original_name' => 'x.pdf', 'uploaded_by' => $request->requester_user_id, 'created_at' => now(), 'updated_at' => now()];
        DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid()]);
        DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid(), 'purpose' => 'evidence']);
        $this->assertRejected(fn () => DB::table('request_attachments')->insert($base + ['id' => (string) Str::uuid(), 'purpose' => 'photo']), '23514');
        $this->assertSame(['evidence', 'other'], DB::table('request_attachments')->orderBy('purpose')->pluck('purpose')->all());
    }

    #[Group('pg-owner')]

    public function test_down_and_up_round_trip_drops_and_restores_constraints_and_indexes(): void
    {
        $request = DistributionRequest::factory()->create(['status' => 'submitted']);
        $location = (int) DB::selectOne("select count(*) c from information_schema.columns where table_name = 'request_locations' and column_name = 'location_id'")->c;

        $this->schema014()->down();

        foreach (self::CHECKS as $suffix) {
            $this->assertSame(0, $this->live("distribution_requests_{$suffix}"), $suffix);
        }
        $this->assertSame(0, (int) DB::selectOne("select count(*) c from pg_indexes where indexname in ('uq_dr_erp_key','uq_rw_open','idx_dr_source_status','idx_dr_dept_created','idx_dr_entered_created','idx_dr_created_at','idx_dr_business_ref','idx_ra_request_purpose')")->c);
        $this->assertSame(0, (int) DB::selectOne("select count(*) c from information_schema.columns where table_name = 'distribution_requests' and column_name in ('source','entered_by','urgent_reason','erp_snapshot')")->c);
        $this->assertSame($location, (int) DB::selectOne("select count(*) c from information_schema.columns where table_name = 'request_locations' and column_name = 'location_id'")->c, '013 keeps its column');
        $this->assertSame(1, $location);
        $this->assertSame(['NO', 'NO'], [
            DB::selectOne("select is_nullable n from information_schema.columns where table_name = 'distribution_requests' and column_name = 'requester_user_id'")->n,
            DB::selectOne("select is_nullable n from information_schema.columns where table_name = 'distribution_requests' and column_name = 'department_id'")->n,
        ]);
        $this->assertStringContainsString("'submitted'", DB::selectOne("select column_default d from information_schema.columns where table_name = 'distribution_requests' and column_name = 'status'")->d);
        $this->assertSame('submitted', DB::table('distribution_requests')->where('id', $request->id)->value('status'));

        $this->schema014()->up();

        foreach (self::CHECKS as $suffix) {
            $this->assertSame(1, $this->live("distribution_requests_{$suffix}"), $suffix);
        }
        $this->assertSame(1, (int) DB::selectOne("select count(*) c from pg_indexes where indexname = 'uq_dr_erp_key'")->c);
        $this->assertSame($request->requester_user_id, DB::table('distribution_requests')->where('id', $request->id)->value('entered_by'));
    }

    #[Group('pg-owner')]

    public function test_down_refuses_with_erp_rows_and_changes_nothing(): void
    {
        DB::table('distribution_requests')->insert($this->row());

        try {
            $this->schema014()->down();
            $this->fail('down() must refuse');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('ERP requests exist', $e->getMessage());
        }
        $this->assertSame(1, $this->live('distribution_requests_entered_by_check'));
        $this->assertSame(1, (int) DB::selectOne("select count(*) c from information_schema.columns where table_name = 'distribution_requests' and column_name = 'erp_snapshot'")->c);
    }

    #[Group('pg-owner')]

    public function test_data_migration_results_satisfy_the_checks_and_roll_back(): void
    {
        $ids = [
            $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Pelanggan menunggu kiriman tabung']),
            $this->legacy(['is_emergency' => true, 'priority' => 'low', 'emergency_reason' => 'ab']),
            $this->legacy(['is_emergency' => true, 'priority' => 'high', 'emergency_reason' => " \t "]),
            $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => str_repeat('é', 700)]),
            $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => null]),
            $this->legacy(['priority' => 'urgent']),
            $this->legacy(['status' => 'submitted']),
            $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'ééééé']),
            $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'éééééééééé']),
            $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'a'.str_repeat(' ', 600).'z']),
        ];
        $other = $this->legacy(['status' => 'closed', 'priority' => 'urgent']);
        $original = DB::table('distribution_requests')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();

        $counts = $this->data015()->migrate(); // every UPDATE runs under the PostgreSQL CHECKs (10..500 characters)

        $this->assertSame(['requests' => 10, 'status' => 2, 'emergency' => 8, 'legacy_urgent' => 1], $counts);
        $this->assertSame(500, mb_strlen(DB::table('distribution_requests')->where('id', $ids[3])->value('urgent_reason')));
        $this->assertSame('[migrasi] ab', DB::table('distribution_requests')->where('id', $ids[1])->value('urgent_reason'));
        $this->assertSame('[migrasi] ééééé', DB::table('distribution_requests')->where('id', $ids[7])->value('urgent_reason'));
        $this->assertSame('éééééééééé', DB::table('distribution_requests')->where('id', $ids[8])->value('urgent_reason'));
        $this->assertSame('[migrasi] a', DB::table('distribution_requests')->where('id', $ids[9])->value('urgent_reason'), 'the cut leaves one non-blank character');
        $this->assertNull(DB::table('distribution_requests')->where('id', $other)->value('urgent_reason'));
        $this->assertSame(['requests' => 0, 'status' => 0, 'emergency' => 0, 'legacy_urgent' => 0], $this->data015()->migrate());

        $command = new Migration015Rollback;
        $command->chunkSize = 3; // DISTINCT + ORDER BY chunking and the row lock path on PostgreSQL
        $report = $command->rollback('pg round trip');

        $this->assertSame(0, $report['fields_skipped']);
        $this->assertSame(10, $report['requests_restored']);
        $this->assertSame(0, DB::table('data_migration_log')->whereNull('rolled_back_at')->count());
        $this->assertEquals($original, DB::table('distribution_requests')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all());
        $audit = json_decode(DB::table('audit_logs')->where('action', 'migration.015.rollback')->value('after'), true);
        $this->assertSame(config('database.connections.pgsql.username'), $audit['db_user']);

        $this->assertSame(10, $this->data015()->migrate()['requests'], 'migrate again after the rollback');

        // A second rollback run (advisory lock released at commit) finds nothing live.
        $this->assertSame(10, $command->rollback('again')['requests_restored']);
        $this->assertSame(0, $command->rollback('and again')['log_rows']);
    }

    #[Group('pg-owner')]

    public function test_rollback_command_and_migration_down_guard_on_postgres(): void
    {
        $id = $this->legacy(['status' => 'submitted']);
        $this->data015()->migrate();
        DB::table('distribution_requests')->where('id', $id)->update(['status' => 'validated']);

        try {
            $this->data015()->down();
            $this->fail('down() must refuse while the log is live');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dms:migration-015-rollback', $e->getMessage());
        }

        Artisan::call('down');
        try {
            $exit = Artisan::call('dms:migration-015-rollback', ['--force' => true, '--reason' => 'pg test']);
            $output = Artisan::output();
        } finally {
            Artisan::call('up');
        }

        $this->assertSame(0, $exit);
        $this->assertStringContainsString("Request {$id} field status left alone", $output);
        $this->assertSame('validated', DB::table('distribution_requests')->where('id', $id)->value('status'));
        $this->data015()->down();
    }
}
