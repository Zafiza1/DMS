<?php

namespace Tests\Feature\Pg;

use App\Console\Commands\CrewPii;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;

/** T-047: PostgreSQL-only parts of migration 022 and `dms:crew-pii`: column type, row locks, advisory lock, json log, round trip. */
#[Group('pgsql')]
class CrewPiiPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_220000_022_encrypt_crew_pii.php');
    }

    private function legacy(?string $license, ?string $ktp = null): string
    {
        $id = (string) Str::uuid();
        DB::table('crew_members')->insert([
            'id' => $id, 'name' => 'Crew PG', 'role' => 'driver', 'license_no' => $license, 'id_number' => $ktp,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    private function type(string $column): string
    {
        return DB::selectOne("select data_type as t from information_schema.columns where table_name = 'crew_members' and column_name = ?", [$column])->t;
    }

    public function test_license_no_is_text_so_ciphertext_fits(): void
    {
        $this->assertSame('text', $this->type('license_no'));
        $this->assertSame('text', $this->type('id_number'));

        $crew = CrewMember::factory()->create(['license_no' => 'SIM-B2-0001']);
        $raw = DB::table('crew_members')->where('id', $crew->id)->value('license_no');
        $this->assertGreaterThan(40, strlen($raw));
        $this->assertSame('SIM-B2-0001', $crew->fresh()->license_no);
    }

    public function test_up_widens_a_legacy_varchar_column_and_encrypts(): void
    {
        DB::statement('alter table crew_members alter column license_no type varchar(40)');
        $this->assertSame('character varying', $this->type('license_no'));
        $id = $this->legacy('SIM-B2-RAHASIA-0001', '3171234567890001');

        $this->migration()->up();

        $this->assertSame('text', $this->type('license_no'));
        $raw = DB::table('crew_members')->where('id', $id)->value('license_no');
        $this->assertStringNotContainsString('RAHASIA', $raw);
        $this->assertSame('SIM-B2-RAHASIA-0001', CrewMember::findOrFail($id)->license_no);

        $this->migration()->up();   // idempotent: no DDL, no second wrap
        $this->assertSame($raw, DB::table('crew_members')->where('id', $id)->value('license_no'));
        $this->assertSame(2, DB::table('data_migration_log')->where('migration', CrewPii::MIGRATION)->count());
        $this->assertSame('json', DB::selectOne("select data_type as t from information_schema.columns where table_name = 'data_migration_log' and column_name = 'new_value'")->t);
    }

    public function test_migration_and_decrypt_hold_the_advisory_lock_of_the_run(): void
    {
        $this->legacy('SIM-1');
        $this->migration()->migrate();

        $other = DB::connection('pgsql_owner');
        $this->assertFalse($this->tryLock($other), 'the migration lock is held until the transaction ends');
    }

    public function test_decrypt_takes_the_same_lock_and_round_trips_with_row_locks(): void
    {
        $id = $this->legacy('SIM-ROUND-TRIP', '3171234567890009');
        $this->migration()->migrate();

        $report = $this->app->make(CrewPii::class)->decrypt('APR-0042', 'pg rehearsal');

        $this->assertSame(2, $report['fields_decrypted']);
        $this->assertSame('SIM-ROUND-TRIP', DB::table('crew_members')->where('id', $id)->value('license_no'));
        $this->assertFalse($this->tryLock(DB::connection('pgsql_owner')));
        $after = json_decode(DB::table('audit_logs')->where('action', 'migration.022.decrypt')->sole()->after, true);
        $this->assertSame(DB::selectOne('select current_user as u')->u, $after['db_user']);
        $this->assertSame(0, DB::table('data_migration_log')->where('migration', CrewPii::MIGRATION)->whereNull('rolled_back_at')->count());
        $this->migration()->down();

        $this->migration()->migrate();
        $this->assertSame('SIM-ROUND-TRIP', CrewMember::findOrFail($id)->license_no);
    }

    public function test_command_refuses_without_approval_and_prints_no_value(): void
    {
        $id = $this->legacy('SIM-SECRET-PG');
        $this->migration()->migrate();

        $this->assertSame(1, Artisan::call('dms:crew-pii', ['--decrypt' => true, '--reason' => 'x', '--force' => true]));
        $this->assertSame(0, Artisan::call('dms:crew-pii'));
        $this->assertStringNotContainsString('SIM-SECRET-PG', Artisan::output());
        $this->assertSame(CrewPii::ENCRYPTED, CrewPii::classify(DB::table('crew_members')->where('id', $id)->value('license_no')));
    }

    public function test_a_payload_of_an_unknown_key_stops_the_migration_on_postgresql_too(): void
    {
        $stranger = (new Encrypter(random_bytes(32), config('app.cipher')))->encryptString('SIM-X');
        $this->legacy($stranger);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('do not decrypt');
        $this->migration()->migrate();
    }

    private function tryLock($connection): bool
    {
        $got = (bool) $connection->selectOne('select pg_try_advisory_lock(hashtext(?)) as ok', [CrewPii::LOCK])->ok;
        if ($got) {
            $connection->select('select pg_advisory_unlock(hashtext(?))', [CrewPii::LOCK]);
        }

        return $got;
    }
}
