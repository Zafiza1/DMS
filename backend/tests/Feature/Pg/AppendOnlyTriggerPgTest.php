<?php

namespace Tests\Feature\Pg;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;
use Tests\Support\ProtectedRows;

/** T-046: TRUNCATE guards (PostgreSQL only: SQLite has no TRUNCATE statement) and the plpgsql behaviour of the SQLSTATE. */
#[Group('pgsql')]
#[Group('pg-owner')]
class AppendOnlyTriggerPgTest extends PgTestCase
{
    use DatabaseTransactions, ProtectedRows;

    /** @return array<string, array{0:string}> */
    public static function guardedProvider(): array
    {
        $tables = array_merge(self::appendOnlyTables(), self::guardedTables());

        return array_combine($tables, array_map(fn ($t) => [$t], $tables));
    }

    /**
     * Behaviour only. `TRUNCATE ... CASCADE` also reaches the tables that reference this one, so for field_events,
     * trip_checklists, field_assist_sessions, role_migration_batches and roles it can be refused by ANOTHER table's
     * trigger: the per-table proof is test_every_protected_table_has_its_own_truncate_trigger (T-046 QA F1).
     */
    #[DataProvider('guardedProvider')]
    public function test_truncate_denied_pg(string $table): void
    {
        $this->assertTriggerRefuses(fn () => DB::unprepared("TRUNCATE {$table} CASCADE"), "TRUNCATE {$table}");
    }

    /** F1: the table's OWN statement-level BEFORE TRUNCATE trigger calling dms_deny_truncate, enabled, from the catalog. */
    #[DataProvider('guardedProvider')]
    public function test_every_protected_table_has_its_own_truncate_trigger(string $table): void
    {
        $count = (int) DB::selectOne(
            "select count(*) c from pg_trigger t
             where t.tgrelid = ?::regclass and not t.tgisinternal and t.tgenabled = 'O'
               and (t.tgtype & 1) = 0 and (t.tgtype & 2) = 2 and (t.tgtype & 32) = 32
               and t.tgfoid = 'public.dms_deny_truncate'::regproc",
            [$table]
        )->c;

        $this->assertSame(1, $count, "{$table}: one statement-level BEFORE TRUNCATE trigger of dms_deny_truncate");
    }

    /** F3: no other table carries a TRUNCATE trigger, and none of the 22 is missing from the test list. */
    public function test_the_truncate_trigger_tables_are_exactly_the_protected_lists(): void
    {
        $actual = array_column(DB::select(
            "select distinct t.tgrelid::regclass::text as t from pg_trigger t
             where not t.tgisinternal and (t.tgtype & 32) = 32 and t.tgfoid = 'public.dms_deny_truncate'::regproc"
        ), 't');
        $expected = array_merge(self::appendOnlyTables(), self::guardedTables());
        sort($actual);
        sort($expected);

        $this->assertSame($expected, $actual);
        $this->assertCount(22, $expected);
    }

    #[DataProvider('appendOnlyProvider')]
    public function test_update_and_delete_denied_with_the_trigger_sqlstate(string $table): void
    {
        $key = $this->protectedRow($table);
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->update([array_key_first($key) => $key[array_key_first($key)]]), "UPDATE {$table}");
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "DELETE {$table}");
    }
}
