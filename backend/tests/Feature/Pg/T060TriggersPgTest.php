<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Identity\Models\RoleMigrationBatch;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;
use Tests\Support\ProtectedRows;

/**
 * T-060 (independent QA, not the builder of T-046): the PostgreSQL-only trigger guarantees of migration 021/027.
 * The lists below are written by hand from DATABASE-SCHEMA 13.5 / 18.1a and compared with the CATALOG, not with the
 * helper lists the builder's tests read. Every statement runs as dms_owner (the table owner): a trigger, not a missing
 * privilege, must be what refuses it. Row fixtures come from ProtectedRows (data only, no assertions from there).
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class T060TriggersPgTest extends PgTestCase
{
    use DatabaseTransactions, ProtectedRows;

    /** SI tables: UPDATE and DELETE (outside the retention path) and TRUNCATE are all refused. */
    private const APPEND_ONLY = [
        'audit_logs', 'plan_versions', 'field_events', 'field_event_discards', 'erp_sync_run_items', 'request_approvals',
        'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'trip_checklists',
        'trip_checklist_results', 'trip_check_ins', 'setup_mode_closures',
    ];

    /** Column-guarded tables: UPDATE only of the mutable columns, DELETE only on the retention path, TRUNCATE refused. */
    private const GUARDED = [
        'field_uploads', 'field_event_reviews', 'field_assist_sessions', 'field_devices', 'trip_assignment_history',
        'role_change_requests', 'role_migration_batches', 'checklist_item_changes', 'roles',
    ];

    /** @return array<string, array{0:string}> */
    public static function appendOnly(): array
    {
        return array_combine(self::APPEND_ONLY, array_map(fn ($t) => [$t], self::APPEND_ONLY));
    }

    /** @return array<string, array{0:string}> */
    public static function allProtected(): array
    {
        $all = array_merge(self::APPEND_ONLY, self::GUARDED);

        return array_combine($all, array_map(fn ($t) => [$t], $all));
    }

    /** @return array<string, array{0:string,1:string}> table => [a column the guard never lets change, its changed value] */
    public static function guardedImmutable(): array
    {
        $ts = fn (string $c) => "{$c} = {$c} + interval '1 day'";

        return [
            'field_uploads' => ['field_uploads', $ts('received_at')],
            'field_event_reviews' => ['field_event_reviews', $ts('created_at')],
            'field_assist_sessions' => ['field_assist_sessions', $ts('created_at')],
            'field_devices' => ['field_devices', $ts('first_seen_at')],
            'trip_assignment_history' => ['trip_assignment_history', $ts('assigned_at')],
            'role_change_requests' => ['role_change_requests', $ts('created_at')],
            'role_migration_batches' => ['role_migration_batches', $ts('taken_at')],
            'checklist_item_changes' => ['checklist_item_changes', $ts('requested_at')],
            'roles' => ['roles', "code = code || 'x'"],
        ];
    }

    #[DataProvider('guardedImmutable')]
    public function test_guarded_table_refuses_a_change_of_an_immutable_column_for_the_owner(string $table, string $set): void
    {
        $key = $this->protectedRowOf($table);

        $this->refusedWith('DM001', fn () => DB::update("update {$table} set {$set} where id = ?", [$key['id']]), "UPDATE {$table}");
        $this->assertTrue(DB::table($table)->where($key)->exists());
    }

    #[DataProvider('guardedImmutable')]
    public function test_guarded_table_refuses_delete_without_a_retention_horizon_for_the_owner(string $table, string $set): void
    {
        if ($table === 'field_devices') {
            // by design (migration 021, delete => null): a device row has no retention rule and no DELETE trigger
            $this->assertNotContains('field_devices', $this->tablesWith('dms_guard_delete'));

            return;
        }
        $key = $this->protectedRowOf($table);
        DB::selectOne("select set_config('dms.retention_horizon', '', true)");

        $this->refusedWith('DM001', fn () => DB::table($table)->where($key)->delete(), "DELETE {$table}");
        $this->assertTrue(DB::table($table)->where($key)->exists());
    }

    public function test_pending_credentials_refuses_update_but_not_its_consuming_delete(): void
    {
        $key = $this->protectedRow('pending_credentials');

        $this->refusedWith('DM001', fn () => DB::table('pending_credentials')->where($key)->update(['new_email' => 'changed@x.test']), 'UPDATE pending_credentials');
        $this->assertSame(1, DB::table('pending_credentials')->where($key)->delete(), 'consumption by DELETE is allowed');
    }

    /** @return list<string> tables carrying a trigger that calls the given function */
    private function tablesWith(string $function): array
    {
        $rows = DB::select(
            'select distinct t.tgrelid::regclass::text as t from pg_trigger t where not t.tgisinternal and t.tgfoid = ?::regproc',
            ["public.{$function}"]
        );
        $tables = array_column($rows, 't');
        sort($tables);

        return $tables;
    }

    /** @param string|list<string> $sqlstate */
    private function refusedWith(string|array $sqlstate, callable $statement, string $message): void
    {
        DB::beginTransaction(); // savepoint: PostgreSQL aborts the transaction after an error
        try {
            $statement();
            $this->fail($message.' (the statement succeeded)');
        } catch (QueryException $e) {
            $this->assertContains($e->errorInfo[0] ?? null, (array) $sqlstate, $message.': '.$e->getMessage());
        } finally {
            DB::rollBack();
        }
    }

    public function test_truncate_trigger_exists_on_exactly_the_22_protected_tables(): void
    {
        $expected = array_merge(self::APPEND_ONLY, self::GUARDED);
        sort($expected);

        $this->assertCount(22, $expected);
        $this->assertSame($expected, $this->tablesWith('dms_deny_truncate'));
    }

    public function test_update_trigger_exists_on_the_append_only_tables_and_pending_credentials_only(): void
    {
        $expected = array_merge(self::APPEND_ONLY, ['pending_credentials']);
        sort($expected);

        $this->assertSame($expected, $this->tablesWith('dms_deny_update'));
    }

    public function test_every_truncate_trigger_is_statement_level_before_and_enabled(): void
    {
        $bad = DB::select(
            "select t.tgrelid::regclass::text as t from pg_trigger t
             where not t.tgisinternal and t.tgfoid = 'public.dms_deny_truncate'::regproc
               and not ((t.tgtype & 1) = 0 and (t.tgtype & 2) = 2 and (t.tgtype & 32) = 32 and t.tgenabled = 'O')"
        );

        $this->assertSame([], array_column($bad, 't'));
    }

    #[DataProvider('allProtected')]
    public function test_truncate_is_refused_for_the_owner_and_the_rows_survive(string $table): void
    {
        $this->protectedRowOf($table);
        $before = (int) DB::selectOne("select count(*) c from {$table}")->c;
        $this->assertGreaterThan(0, $before);

        $this->refusedWith('DM001', fn () => DB::unprepared("TRUNCATE {$table} CASCADE"), "TRUNCATE {$table} CASCADE");
        // without CASCADE a referenced table is refused earlier by the FK check (0A000): refused either way
        $this->refusedWith(['DM001', '0A000'], fn () => DB::unprepared("TRUNCATE ONLY {$table}"), "TRUNCATE ONLY {$table}");

        $this->assertSame($before, (int) DB::selectOne("select count(*) c from {$table}")->c, 'no row lost');
    }

    #[DataProvider('appendOnly')]
    public function test_update_is_refused_for_the_owner_even_when_nothing_changes(string $table): void
    {
        $key = $this->protectedRowOf($table);
        $column = array_key_first($key);

        $this->refusedWith('DM001', fn () => DB::table($table)->where($key)->update([$column => $key[$column]]), "UPDATE {$table}");
        $this->assertTrue(DB::table($table)->where($key)->exists());
    }

    #[DataProvider('appendOnly')]
    public function test_delete_is_refused_for_the_owner_without_a_retention_horizon(string $table): void
    {
        $key = $this->protectedRowOf($table);
        DB::selectOne("select set_config('dms.retention_horizon', '', true)");

        $this->refusedWith('DM001', fn () => DB::table($table)->where($key)->delete(), "DELETE {$table}");
        $this->assertTrue(DB::table($table)->where($key)->exists());
    }

    public function test_a_malformed_horizon_is_not_a_way_around_the_guard(): void
    {
        $key = $this->protectedRowOf('audit_logs');

        foreach (['not-a-date', '9999-12-31 00:00:00', "' or 1=1 --"] as $horizon) {
            DB::selectOne("select set_config('dms.retention_horizon', ?, true)", [$horizon]);
            $threw = false;
            try {
                DB::beginTransaction();
                DB::table('audit_logs')->where($key)->delete();
            } catch (QueryException) {
                $threw = true; // either DM001 or an invalid-timestamp error is acceptable: the row must stay
            } finally {
                DB::rollBack();
            }
            // A far-future horizon legitimately makes a 200-day-old row deletable (the owner sets it on purpose).
            if ($horizon !== '9999-12-31 00:00:00') {
                $this->assertTrue($threw, "horizon '{$horizon}' must not allow the delete");
                $this->assertTrue(DB::table('audit_logs')->where($key)->exists());
            }
        }
    }

    public function test_the_trigger_is_not_bypassed_by_a_plain_session_replication_role_for_dms_app(): void
    {
        // dms_app is not a superuser: it cannot switch triggers off. (Owner/superuser could: that is why the app never uses them.)
        $this->refusedWith('42501', fn () => DB::connection('pgsql_app')->statement('SET session_replication_role = replica'), 'dms_app session_replication_role');
    }

    /** The key of one fresh row of the table (the builders' fixtures, used as data only). */
    private function protectedRowOf(string $table): array
    {
        return match ($table) {
            'field_uploads', 'field_event_reviews', 'field_assist_sessions', 'field_devices', 'trip_assignment_history',
            'role_change_requests', 'role_migration_batches', 'checklist_item_changes', 'roles' => $this->guardedRow($table),
            default => $this->protectedRow($table),
        };
    }

    private function guardedRow(string $table): array
    {
        $class = [
            'field_uploads' => FieldUpload::class,
            'field_event_reviews' => FieldEventReview::class,
            'field_assist_sessions' => FieldAssistSession::class,
            'field_devices' => FieldDevice::class,
            'trip_assignment_history' => TripAssignmentHistory::class,
            'role_change_requests' => RoleChangeRequest::class,
            'role_migration_batches' => RoleMigrationBatch::class,
        ][$table] ?? null;

        if ($class !== null) {
            return ['id' => $class::factory()->create()->id];
        }
        if ($table === 'roles') {
            return ['id' => $this->insertRole('t060-'.substr((string) Str::uuid(), 0, 8))];
        }

        return ['id' => $this->checklistChange()->id];
    }
}
