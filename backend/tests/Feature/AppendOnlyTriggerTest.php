<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ProtectedRows;
use Tests\TestCase;

/**
 * T-046 / ST-07: raw UPDATE and DELETE on the append-only tables are refused by trigger (both engines). TRUNCATE has
 * no SQLite statement: it is proven on PostgreSQL in Pg\AppendOnlyTriggerPgTest (the report says so).
 */
#[Group('pg-owner')]
class AppendOnlyTriggerTest extends TestCase
{
    use ProtectedRows, RefreshDatabase;

    #[DataProvider('appendOnlyProvider')]
    public function test_update_denied(string $table): void
    {
        $key = $this->protectedRow($table);
        $column = array_key_first($key);

        // A no-op SET still fires the row trigger: the rule is "never touched", not "never changed".
        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->update([$column => $key[$column]]), "UPDATE on {$table}");
        $this->assertSame(1, DB::table($table)->where($key)->count());
    }

    #[DataProvider('appendOnlyProvider')]
    public function test_delete_denied(string $table): void
    {
        $key = $this->protectedRow($table);

        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->delete(), "DELETE on {$table}");
        $this->assertSame(1, DB::table($table)->where($key)->count());
    }

    public function test_insert_still_works(): void
    {
        foreach (self::appendOnlyTables() as $table) {
            $this->assertSame(1, DB::table($table)->where($this->protectedRow($table))->count(), $table);
        }
    }

    /** Migration 027: a pending credential is never updated, but its consumption is a plain DELETE (no delete guard). */
    #[DataProvider('noUpdateProvider')]
    public function test_no_update_table_refuses_update_but_is_consumed_by_delete(string $table): void
    {
        $key = $this->protectedRow($table);
        $column = array_key_first($key);

        $this->assertTriggerRefuses(fn () => DB::table($table)->where($key)->update(['new_email' => 'changed@x.test']), "UPDATE on {$table}");
        $this->assertSame(1, DB::table($table)->where($key)->count());
        $this->assertSame(1, DB::table($table)->where($column, $key[$column])->delete(), "{$table}: consumption DELETE must work");
        $this->assertSame(0, DB::table($table)->where($key)->count());
    }

    /** @return array<string, array{0:string}> */
    public static function noUpdateProvider(): array
    {
        return array_combine(self::noUpdateTables(), array_map(fn ($t) => [$t], self::noUpdateTables()));
    }
}
