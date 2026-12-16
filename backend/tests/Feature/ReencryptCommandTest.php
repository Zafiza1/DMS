<?php

namespace Tests\Feature;

use App\Console\Commands\Reencrypt;
use App\Domain\Fleet\Models\CrewMember;
use App\Support\Encryption\EncryptedColumns;
use App\Support\Encryption\ReencryptRefused;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-048: behaviour of `dms:reencrypt` (guards, atomicity, no secret in output, logs or audit). */
class ReencryptCommandTest extends TestCase
{
    use ReencryptRotatesKeys, RefreshDatabase;

    public function test_output_log_and_audit_never_carry_plaintext_or_ciphertext(): void
    {
        $ids = $this->seedUnderOldKey('SIM-LEAK-CHECK', '3171234567890099', 'erp-secret-leak');
        $oldRaw = DB::table('crew_members')->where('id', $ids['crew'])->value('license_no');
        $this->rotateKeys();
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logged) {
            $logged[] = $e->message.json_encode($e->context);
        });

        $this->assertSame(0, Artisan::call('dms:reencrypt', ['--force' => true]));
        $newRaw = DB::table('crew_members')->where('id', $ids['crew'])->value('license_no');
        $audit = (string) DB::table('audit_logs')->where('action', Reencrypt::ACTION)->sole()->after;

        $everything = Artisan::output().implode('', $logged).$audit;
        foreach (['SIM-LEAK-CHECK', '3171234567890099', 'erp-secret-leak', $oldRaw, $newRaw] as $secret) {
            $this->assertStringNotContainsString($secret, $everything);
        }
        $after = json_decode($audit, true);
        $this->assertSame(3, $after['values_rewritten']);
        $this->assertSame(DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null, $after['db_user']);
    }

    public function test_an_undecryptable_value_stops_the_run_before_any_write_and_lists_the_id_only(): void
    {
        $good = $this->seedUnderOldKey();
        $bad = $this->seedUnderOldKey('SIM-BAD', '3171234567890003', 'x');
        $stranger = (new Encrypter(random_bytes(32), config('app.cipher')))->encryptString('lost');
        DB::table('crew_members')->where('id', $bad['crew'])->update(['id_number' => $stranger]);
        DB::table('crew_members')->where('id', $good['crew'])->update(['license_no' => 'plain-not-a-payload']);
        $this->rotateKeys();
        $before = DB::table('crew_members')->orderBy('id')->get()->all();

        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--force' => true]));

        $out = Artisan::output();
        $this->assertStringContainsString($bad['crew'], $out);
        $this->assertStringContainsString($good['crew'], $out);
        $this->assertStringNotContainsString($stranger, $out);
        $this->assertStringNotContainsString('plain-not-a-payload', $out);
        $this->assertStringContainsString('nothing was changed', $out);
        $this->assertEquals($before, DB::table('crew_members')->orderBy('id')->get()->all());
        $this->assertSame(0, DB::table('audit_logs')->where('action', Reencrypt::ACTION)->count());
    }

    public function test_a_concurrent_edit_aborts_the_write(): void
    {
        $ids = $this->seedUnderOldKey();
        $this->rotateKeys();
        $stale = DB::table('crew_members')->where('id', $ids['crew'])->value('license_no');
        DB::table('crew_members')->where('id', $ids['crew'])->update(['license_no' => $this->newEncrypter()->encryptString('edited')]);

        $rewrite = new \ReflectionMethod(Reencrypt::class, 'rewrite');
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('expected 1 (concurrent edit)');
        $rewrite->invoke($this->app->make(Reencrypt::class), ['table' => 'crew_members', 'key' => 'id', 'column' => 'license_no'], $ids['crew'], $stale);
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_a_failure_after_the_writes_rolls_everything_back_and_hides_the_message(): void
    {
        $ids = $this->seedUnderOldKey('SIM-ROLLBACK', '3171234567890055', 'erp-secret-rb');
        $this->rotateKeys();
        $before = [DB::table('crew_members')->where('id', $ids['crew'])->first(), DB::table('erp_connections')->where('id', $ids['erp'])->first()];
        // the audit insert is the last statement of the run: make it fail with a message that carries a "secret"
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("CREATE FUNCTION t048_fail() RETURNS trigger LANGUAGE plpgsql AS \$f\$ BEGIN RAISE EXCEPTION 'boom-SIM-ROLLBACK'; END \$f\$");
            DB::unprepared("CREATE TRIGGER t048_fail BEFORE INSERT ON audit_logs FOR EACH ROW WHEN (NEW.action = 'key.reencrypted') EXECUTE FUNCTION t048_fail()");
        } else {
            DB::statement("CREATE TRIGGER t048_fail BEFORE INSERT ON audit_logs WHEN NEW.action = 'key.reencrypted' BEGIN SELECT RAISE(ABORT, 'boom-SIM-ROLLBACK'); END");
        }
        $logged = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$logged) {
            $logged[] = $e->message.json_encode($e->context);
        });

        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--force' => true]));

        $shown = Artisan::output().implode('', $logged);
        $this->assertStringContainsString('QueryException', $shown, 'the exception class is shown');
        $this->assertStringNotContainsString('boom-SIM-ROLLBACK', $shown, 'the raw message (SQL, values) is not');
        $this->assertStringNotContainsString('SIM-ROLLBACK', $shown);
        $this->assertEquals($before[0], DB::table('crew_members')->where('id', $ids['crew'])->first());
        $this->assertEquals($before[1], DB::table('erp_connections')->where('id', $ids['erp'])->first());
    }

    public function test_a_stuck_key_cursor_fails_fast(): void
    {
        $this->seedUnderOldKey();
        $this->seedUnderOldKey('SIM-2', '3171234567890002', 'x');
        $this->rotateKeys();
        $command = $this->app->make(Reencrypt::class);
        $command->chunkSize = 1;
        // a subclass whose chunk() never advances would loop forever: simulate by a page that repeats
        $chunk = new \ReflectionMethod(Reencrypt::class, 'chunk');
        $pages = 0;
        try {
            $chunk->invoke($command, ['table' => 'crew_members', 'key' => 'id', 'column' => 'license_no'], function () use (&$pages) {
                if (++$pages > 50) {
                    throw new \LogicException('runaway');
                }
            });
        } catch (\LogicException) {
            $this->fail('the cursor must advance past each page');
        }
        $this->assertSame(2, $pages);
    }

    public function test_a_model_with_its_own_connection_is_refused(): void
    {
        $model = new class extends Model
        {
            protected $connection = 'other';

            protected function casts(): array
            {
                return ['s' => 'encrypted'];
            }
        };
        $this->expectException(ReencryptRefused::class);
        EncryptedColumns::columnsOf($model);
    }

    public function test_subclasses_of_the_encrypted_array_casts_are_detected(): void
    {
        $cast = new ReencryptFixtureCast;
        $this->assertTrue(EncryptedColumns::isEncryptedCast($cast::class));
        $model = new class extends Model
        {
            protected function casts(): array
            {
                return ['s' => 'encrypted:collection', 't' => 'array'];
            }
        };
        $this->assertSame(['s'], array_column(EncryptedColumns::columnsOf($model), 'column'));
    }

    public function test_chunked_run_rewrites_every_row(): void
    {
        $ids = [];
        foreach (range(1, 5) as $n) {
            $ids[] = $this->seedUnderOldKey("SIM-$n", '31712345678900'.$n.$n, "s$n");
        }
        $this->rotateKeys();
        $command = $this->app->make(Reencrypt::class);
        $command->chunkSize = 2;

        $report = $command->rotate(false);

        $this->assertSame(15, $report['old']);
        $this->assertSame(10, $report['rows']);
        foreach ($ids as $n => $row) {
            $this->assertSame('SIM-'.($n + 1), CrewMember::findOrFail($row['crew'])->license_no);
        }
    }

    public function test_refused_outside_maintenance_mode_in_production(): void
    {
        $this->seedUnderOldKey();
        $this->rotateKeys();
        $this->app['env'] = 'production';

        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--force' => true]));
        $this->assertStringContainsString('maintenance mode', Artisan::output());
        $this->assertSame(1, Artisan::call('dms:reencrypt', ['--check' => true]), 'check is read-only and allowed; it reports old-key rows');
    }
}
