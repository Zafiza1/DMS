<?php

namespace Tests\Feature\Pg;

use App\Console\Commands\CrewPii;
use App\Console\Commands\Reencrypt;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\ReencryptRotatesKeys;
use Tests\Support\PgTestCase;

/**
 * T-048: `dms:reencrypt` on PostgreSQL under the migration 021 triggers and the T-046 grants. crew_members and
 * erp_connections are not trigger-guarded, so the rewrite works for dms_owner (the documented runner) and, since
 * grants.sql gives it UPDATE there plus INSERT on audit_logs, also for dms_app. Each test runs in a transaction
 * on its connection and rolls back (audit_logs is append-only: nothing may be committed).
 */
#[Group('pgsql')]
class ReencryptPgTest extends PgTestCase
{
    use ReencryptRotatesKeys;

    protected function setUp(): void
    {
        parent::setUp();
        // RefreshDatabase in other tests drops the grants; apply them again like DbGrantsTest does.
        $sql = implode("\n", array_filter(explode("\n", (string) file_get_contents(base_path('../deploy/db/grants.sql'))), fn ($l) => ! str_starts_with($l, '\\')));
        DB::connection('pgsql_owner')->unprepared($sql);
    }

    private function runUnder(string $connection): void
    {
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection($connection);
        DB::beginTransaction();
        try {
            $ids = $this->seedUnderOldKey('SIM-PG-ROTATE', '3171234567890042', 'erp-secret-pg');
            $this->rotateKeys();

            $this->assertSame(1, Artisan::call('dms:reencrypt', ['--check' => true]));
            $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]), Artisan::output());
            $this->assertSame(0, Artisan::call('dms:reencrypt', ['--check' => true]));

            foreach ([['crew_members', $ids['crew'], 'license_no'], ['crew_members', $ids['crew'], 'id_number'], ['erp_connections', $ids['erp'], 'secret']] as [$t, $id, $col]) {
                $raw = DB::table($t)->where('id', $id)->value($col);
                $this->assertTrue($this->decryptsWith($this->newEncrypter(), $raw));
                $this->assertFalse($this->decryptsWith($this->oldEncrypter(), $raw));
            }
            $this->assertSame('SIM-PG-ROTATE', CrewMember::findOrFail($ids['crew'])->license_no);
            $this->assertSame('erp-secret-pg', ErpConnection::findOrFail($ids['erp'])->secret);
            $audit = DB::table('audit_logs')->where('action', Reencrypt::ACTION)->sole();
            $this->assertSame(DB::selectOne('select current_user as u')->u, json_decode((string) $audit->after, true)['db_user']);
        } finally {
            DB::rollBack();
            DB::setDefaultConnection($original);
        }
    }

    public function test_reencrypt_works_as_owner_under_the_021_triggers(): void
    {
        $this->runUnder(config('database.default'));
    }

    public function test_reencrypt_works_as_the_app_role_with_its_grants(): void
    {
        $this->runUnder('pgsql_app');
    }

    public function test_check_is_read_only_on_postgres(): void
    {
        foreach ([config('database.default'), 'pgsql_app'] as $connection) {
            DB::setDefaultConnection($connection);
            DB::beginTransaction();
            try {
                $this->seedUnderOldKey();
                $this->rotateKeys();
                $snapshot = fn () => [
                    DB::table('crew_members')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
                    DB::table('erp_connections')->orderBy('id')->get()->map(fn ($r) => (array) $r)->all(),
                    DB::table('audit_logs')->count(),
                ];
                $before = $snapshot();

                $this->assertSame(1, Artisan::call('dms:reencrypt', ['--check' => true]));

                $this->assertSame($before, $snapshot());
            } finally {
                DB::rollBack();
                DB::setDefaultConnection(config('database.default'));
            }
        }
    }

    public function test_a_held_lock_makes_the_command_refuse_and_it_shares_the_crew_pii_key(): void
    {
        $this->assertSame(CrewPii::LOCK, Reencrypt::LOCK, 'rotation and PII decrypt must not overlap');
        $other = DB::connection('pgsql_owner');
        DB::beginTransaction();
        try {
            $ids = $this->seedUnderOldKey();
            $this->rotateKeys();
            $before = DB::table('crew_members')->where('id', $ids['crew'])->value('license_no');
            $other->selectOne('select pg_advisory_lock(hashtext(?))', [CrewPii::LOCK]);
            try {
                $this->assertSame(1, Artisan::call('dms:reencrypt', ['--force' => true]));
                $this->assertStringContainsString('holds the lock', Artisan::output());
                $this->assertSame($before, DB::table('crew_members')->where('id', $ids['crew'])->value('license_no'));
            } finally {
                $other->selectOne('select pg_advisory_unlock(hashtext(?))', [CrewPii::LOCK]);
            }
            $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]), 'free again');
        } finally {
            DB::rollBack();
        }
    }

    public function test_the_columns_are_not_trigger_guarded(): void
    {
        $guarded = DB::table('pg_trigger')->join('pg_class', 'pg_class.oid', '=', 'pg_trigger.tgrelid')->where('pg_trigger.tgisinternal', false)
            ->whereIn('pg_class.relname', ['crew_members', 'erp_connections'])->pluck('pg_class.relname')->all();
        $this->assertSame([], $guarded, 'a trigger on these tables would need a rotation path in dms_guard_columns');
    }
}
