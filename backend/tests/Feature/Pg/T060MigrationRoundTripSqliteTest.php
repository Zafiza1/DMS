<?php

namespace Tests\Feature\Pg;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T-060: the SQLite half of "migration up/down/up on PG17 and SQLite". Runs on SQLite only (it is the engine of the
 * default suite) and is skipped on PostgreSQL, where T060MigrationRoundTripPgTest covers the same ground. Not in group
 * `pgsql`: the pgsql group must run on PostgreSQL only.
 */
class T060MigrationRoundTripSqliteTest extends TestCase
{
    use DatabaseTransactions;

    private function fingerprint(): array
    {
        return array_map(
            fn ($r) => $r->type.'|'.$r->name.'|'.$r->sql,
            DB::select("select type, name, sql from sqlite_master where name not like 'sqlite_%' order by type, name")
        );
    }

    public function test_migrate_reset_and_migrate_again_gives_the_same_schema_including_triggers(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('SQLite-only: PostgreSQL is covered by T060MigrationRoundTripPgTest.');
        }
        Artisan::call('migrate', ['--force' => true]);
        $first = $this->fingerprint();
        $this->assertNotEmpty(array_filter($first, fn ($r) => str_starts_with($r, 'trigger|dms_audit_logs')), 'the append-only triggers exist on SQLite');

        $this->assertSame(0, Artisan::call('migrate:reset', ['--force' => true]), Artisan::output());
        $this->assertSame([], array_values(array_filter($this->fingerprint(), fn ($r) => ! str_contains($r, '|migrations'))), 'everything but the migrations table is gone');

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]), Artisan::output());
        $this->assertSame($first, $this->fingerprint());
    }
}
