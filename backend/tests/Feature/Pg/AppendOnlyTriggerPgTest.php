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
class AppendOnlyTriggerPgTest extends PgTestCase
{
    use DatabaseTransactions, ProtectedRows;

    /** @return array<string, array{0:string}> */
    public static function guardedProvider(): array
    {
        $tables = array_merge(self::appendOnlyTables(), [
            'field_uploads', 'field_event_reviews', 'field_assist_sessions', 'field_devices', 'trip_assignment_history',
            'role_change_requests', 'role_migration_batches', 'checklist_item_changes', 'roles',
        ]);

        return array_combine($tables, array_map(fn ($t) => [$t], $tables));
    }

    #[DataProvider('guardedProvider')]
    public function test_truncate_denied_pg(string $table): void
    {
        $this->assertTriggerRefuses(fn () => DB::unprepared("TRUNCATE {$table} CASCADE"), "TRUNCATE {$table}");
    }

    #[DataProvider('appendOnlyProvider')]
    public function test_update_and_delete_denied_with_the_trigger_sqlstate(string $table): void
    {
        $key = $this->protectedRow($table);
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->update([array_key_first($key) => $key[array_key_first($key)]]), "UPDATE {$table}");
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "DELETE {$table}");
    }
}
