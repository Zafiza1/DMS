<?php

namespace Tests\Feature;

use App\Console\Commands\CrewPii;
use App\Domain\Fleet\Models\CrewMember;
use App\Support\OperatorIdentity;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Foundation\MaintenanceMode as MaintenanceModeContract;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-047: data migration 022 (encrypt crew license_no and id_number) and the approved decrypt rollback `dms:crew-pii --decrypt`. */
#[Group('pg-owner')]
class CrewPiiMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const LICENSE = 'SIM-B2-RAHASIA-0001';

    private const KTP = '3171234567890001';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setMaintenance(false);
    }

    /** A fake maintenance driver: the real one writes storage/framework/down, shared by parallel runs (T-047 review F9). */
    private function setMaintenance(bool $down): void
    {
        $this->app->instance(MaintenanceModeContract::class, new class($down) implements MaintenanceModeContract
        {
            public function __construct(private bool $down) {}

            public function activate(array $payload): void
            {
                $this->down = true;
            }

            public function deactivate(): void
            {
                $this->down = false;
            }

            public function active(): bool
            {
                return $this->down;
            }

            public function data(): array
            {
                return [];
            }
        });
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_220000_022_encrypt_crew_pii.php');
    }

    /** A legacy crew member: plaintext written straight to the table, as before 022. */
    private function legacy(?string $license = self::LICENSE, ?string $ktp = self::KTP, array $extra = []): string
    {
        $id = (string) Str::uuid();
        DB::table('crew_members')->insert($extra + [
            'id' => $id, 'name' => 'Crew '.substr($id, 0, 8), 'role' => 'driver', 'license_no' => $license, 'id_number' => $ktp,
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    private function raw(string $id, string $field): mixed
    {
        return DB::table('crew_members')->where('id', $id)->value($field);
    }

    private function logRows(): Collection
    {
        return DB::table('data_migration_log')->where('migration', CrewPii::MIGRATION)->get();
    }

    /** @return array{exit: int, output: string} */
    private function decrypt(array $args = [], bool $maintenance = false): array
    {
        $args += ['--decrypt' => true, '--approved' => 'APR-0042', '--reason' => 'rehearsal on a copy', '--force' => true];
        $args = array_filter($args, fn ($v) => $v !== null);
        if ($maintenance) {
            $this->setMaintenance(true);
        }
        try {
            $exit = Artisan::call('dms:crew-pii', $args);
            $output = Artisan::output();
        } finally {
            if ($maintenance) {
                $this->setMaintenance(false);
            }
        }

        return ['exit' => $exit, 'output' => $output];
    }

    /** Makes every UPDATE of crew_members fail, to prove the failure message carries no value. Both engines. */
    private function blockUpdates(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("create function crew_block_fn() returns trigger language plpgsql as $$ begin raise exception 'blocked'; end $$");
            DB::statement('create trigger crew_block before update on crew_members for each row execute function crew_block_fn()');

            return;
        }
        DB::statement("create trigger crew_block before update on crew_members begin select raise(abort, 'blocked'); end");
    }

    private function unblockUpdates(): void
    {
        DB::statement('drop trigger crew_block'.(DB::getDriverName() === 'pgsql' ? ' on crew_members' : ''));
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('drop function crew_block_fn()');
        }
    }

    public function test_raw_sql_is_ciphertext(): void
    {
        $a = $this->legacy();
        $b = $this->legacy('SIM-B1-0002', null);
        $c = $this->legacy(null, null);

        $report = $this->migration()->migrate();

        $this->assertSame(['rows' => 2, 'fields' => 3, 'already_encrypted' => 0], $report);
        foreach ([[$a, 'license_no', self::LICENSE], [$a, 'id_number', self::KTP], [$b, 'license_no', 'SIM-B1-0002']] as [$id, $field, $plain]) {
            $raw = $this->raw($id, $field);
            $this->assertStringNotContainsString($plain, $raw);
            $this->assertSame(CrewPii::ENCRYPTED, CrewPii::classify($raw));
            $this->assertGreaterThan(100, strlen($raw), 'a Laravel payload is far longer than the 40 characters of the old column');
        }
        $this->assertNull($this->raw($b, 'id_number'));
        $this->assertNull($this->raw($c, 'license_no'));
    }

    public function test_model_returns_original(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();

        $crew = CrewMember::findOrFail($id);
        $this->assertSame(self::LICENSE, $crew->license_no);
        $this->assertSame(self::KTP, $crew->id_number);

        // A row written by the application after 022 is ciphertext too, and a long value fits whatever the column type is.
        $new = CrewMember::factory()->create(['license_no' => str_repeat('L', 300)]);
        $this->assertStringNotContainsString('LLLL', $this->raw($new->id, 'license_no'));
        $this->assertSame(str_repeat('L', 300), $new->fresh()->license_no);
    }

    public function test_rerun_skips_encrypted(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $licence = $this->raw($id, 'license_no');
        $before = [DB::table('audit_logs')->count(), $this->logRows()->count()];

        $report = $this->migration()->migrate();

        $this->assertSame(['rows' => 0, 'fields' => 0, 'already_encrypted' => 2], $report);
        $this->assertSame($licence, $this->raw($id, 'license_no'), 'ciphertext is not wrapped a second time');
        $this->assertSame($before, [DB::table('audit_logs')->count(), $this->logRows()->count()]);
        $this->assertSame(self::LICENSE, CrewMember::findOrFail($id)->license_no);
    }

    public function test_payload_of_an_unknown_key_stops_the_migration_and_writes_nothing(): void
    {
        $stranger = (new Encrypter(random_bytes(32), config('app.cipher')))->encryptString('SIM-ROTATING');
        $plain = $this->legacy();
        $foreign = $this->legacy($stranger, null);

        try {
            $this->migration()->migrate();
            $this->fail('a payload that does not decrypt must stop the migration');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($foreign, $e->getMessage());
            $this->assertStringContainsString('license_no', $e->getMessage());
            $this->assertStringNotContainsString('SIM-ROTATING', $e->getMessage());
        }
        $this->assertSame($stranger, $this->raw($foreign, 'license_no'), 'not wrapped');
        $this->assertSame(self::LICENSE, $this->raw($plain, 'license_no'), 'the whole run was rolled back');
        $this->assertSame(0, $this->logRows()->count());
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    public function test_payload_of_a_previous_key_counts_as_encrypted_and_is_left_for_reencrypt(): void
    {
        $oldKey = random_bytes(32);
        $cipher = (new Encrypter($oldKey, config('app.cipher')))->encryptString('SIM-ROTATING');
        $id = $this->legacy($cipher, null);
        config(['app.previous_keys' => ['base64:'.base64_encode($oldKey)]]);
        $this->app->forgetInstance('encrypter');
        Crypt::clearResolvedInstance('encrypter');

        $this->assertSame(['rows' => 0, 'fields' => 0, 'already_encrypted' => 1], $this->migration()->migrate());
        $this->assertSame($cipher, $this->raw($id, 'license_no'));
        $this->assertSame('SIM-ROTATING', CrewMember::findOrFail($id)->license_no);
    }

    public function test_log_has_no_values(): void
    {
        $ids = [$this->legacy(), $this->legacy('SIM-B1-0002', '3171234567890002')];
        $this->migration()->migrate();
        $this->decrypt(maintenance: true);
        $this->migration()->migrate();

        $dump = json_encode([
            DB::table('data_migration_log')->get(), DB::table('audit_logs')->get(),
        ]);
        foreach ([self::LICENSE, self::KTP, 'SIM-B1-0002', '3171234567890002'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
        $log = $this->logRows();
        $this->assertCount(4, $log);
        $this->assertEqualsCanonicalizing($ids, $log->pluck('entity_id')->unique()->values()->all());
        $this->assertEqualsCanonicalizing(['license_no', 'id_number'], $log->pluck('field')->unique()->values()->all());
        $this->assertNull($log->first()->old_value);
        $this->assertNull($log->first()->rolled_back_at, 'the second encrypt revived the stamped rows');
        $audit = json_decode(DB::table('audit_logs')->where('action', 'migration.022.encrypt')->orderByDesc('created_at')->first()->after, true);
        $this->assertSame(['rows', 'fields', 'already_encrypted', 'operator', 'host', 'env'], array_slice(array_keys($audit), 0, 6));
    }

    public function test_chunks_cross_the_chunk_size_and_keep_every_row(): void
    {
        $ids = [];
        for ($i = 0; $i < 450; $i++) {
            $ids[] = $this->legacy(sprintf('SIM-%04d', $i), $i % 2 ? sprintf('31%014d', $i) : null);
        }

        $report = $this->migration()->migrate();

        $this->assertSame(450, $report['rows']);
        $this->assertSame(675, $report['fields']);
        $this->assertSame(675, $this->logRows()->count());
        $this->assertSame('SIM-0449', CrewMember::findOrFail($ids[449])->license_no);
        $this->assertSame(0, DB::table('crew_members')->where('license_no', 'like', 'SIM-%')->count());
    }

    public function test_refuses_outside_maintenance_in_production_and_writes_nothing(): void
    {
        $id = $this->legacy();
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->migration()->migrate();
            $this->fail('production without maintenance mode must be refused');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('maintenance mode', $e->getMessage());
        }
        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
        $this->assertSame(0, $this->logRows()->count());

        $this->setMaintenance(true);
        try {
            $this->assertSame(2, $this->migration()->migrate()['fields']);
        } finally {
            $this->setMaintenance(false);
        }
    }

    public function test_nothing_to_encrypt_passes_in_production_without_maintenance(): void
    {
        $this->legacy(null, null);
        $this->app->detectEnvironment(fn () => 'production');

        $this->assertSame(0, $this->migration()->migrate()['rows']);
    }

    public function test_failed_statement_does_not_leak_the_plaintext(): void
    {
        $id = $this->legacy();
        $this->blockUpdates();

        try {
            $this->migration()->migrate();
            $this->fail('the blocked update must fail');
        } catch (RuntimeException $e) {
            $this->assertNull($e->getPrevious());
            $this->assertStringContainsString($id, $e->getMessage());
            foreach ([self::LICENSE, self::KTP] as $secret) {
                $this->assertStringNotContainsString($secret, $e->getMessage());
            }
        } finally {
            $this->unblockUpdates();
        }
        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
    }

    public function test_down_refuses_while_live_log_rows_exist_and_passes_after_decrypt(): void
    {
        $this->legacy();
        $this->migration()->migrate();

        try {
            $this->migration()->down();
            $this->fail('down must refuse over live 022 rows');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dms:crew-pii --decrypt', $e->getMessage());
        }

        $this->assertSame(0, $this->decrypt()['exit']);
        $this->migration()->down();
        $this->assertTrue(true);
    }

    public function test_migrate_decrypt_migrate_round_trip(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $this->decrypt();
        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
        $this->assertSame(self::KTP, $this->raw($id, 'id_number'));
        $this->migration()->down();

        $this->migration()->migrate();
        $this->assertStringNotContainsString(self::KTP, $this->raw($id, 'id_number'));
        $this->assertSame(self::KTP, CrewMember::findOrFail($id)->id_number);
        $this->assertSame(2, $this->logRows()->count());
        $this->assertNull($this->logRows()->first()->rolled_back_at);
    }

    public function test_decrypt_requires_approval_flag(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $cipher = $this->raw($id, 'license_no');
        $auditBefore = DB::table('audit_logs')->count();

        foreach ([null, '', 'yes', 'APR-1', 'apr-0042', 'APR-0042; drop', 'APR-00421'] as $bad) {
            $result = $this->decrypt(['--approved' => $bad]);
            $this->assertSame(1, $result['exit'], 'approval '.var_export($bad, true));
            $this->assertStringContainsString('--approved=APR-nnnn', $result['output']);
        }
        $this->assertSame($cipher, $this->raw($id, 'license_no'));
        $this->assertSame($auditBefore, DB::table('audit_logs')->count());
        $this->assertNull($this->logRows()->first()->rolled_back_at);

        $this->assertSame(0, $this->decrypt(['--approved' => 'APR-0042'])['exit']);
        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
    }

    public function test_decrypt_refuses_without_reason_or_with_a_bad_one(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();

        foreach ([null, '   ', str_repeat('x', CrewPii::MAX_REASON + 1), "line\nbreak", "tab\there", "nu\x00ll"] as $bad) {
            $this->assertSame(1, $this->decrypt(['--reason' => $bad])['exit'], 'reason '.json_encode($bad));
        }
        $this->assertSame(CrewPii::ENCRYPTED, CrewPii::classify($this->raw($id, 'license_no')));
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'like', '%decrypt%')->count());
    }

    public function test_decrypt_refuses_in_production_outside_maintenance_and_runs_inside_it(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $this->app->detectEnvironment(fn () => 'production');

        $result = $this->decrypt();
        $this->assertSame(1, $result['exit']);
        $this->assertStringContainsString('maintenance mode', $result['output']);
        $this->assertSame(CrewPii::ENCRYPTED, CrewPii::classify($this->raw($id, 'license_no')));

        $this->assertSame(0, $this->decrypt(maintenance: true)['exit']);
        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
    }

    public function test_decrypt_audited(): void
    {
        $a = $this->legacy();
        $b = $this->legacy('SIM-B1-0002', null);
        $c = $this->legacy(null, null);
        $this->migration()->migrate();
        $messages = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$messages) {
            $messages[] = $e->message.json_encode($e->context);
        });

        $result = $this->decrypt(['--reason' => 'rehearsal on a copy'], maintenance: true);

        $this->assertSame(0, $result['exit']);
        $this->assertSame(self::LICENSE, $this->raw($a, 'license_no'));
        $this->assertSame(self::KTP, $this->raw($a, 'id_number'));
        $this->assertSame('SIM-B1-0002', $this->raw($b, 'license_no'));
        $this->assertNull($this->raw($c, 'license_no'));

        $run = DB::table('audit_logs')->where('action', 'migration.022.decrypt')->sole();
        $after = json_decode($run->after, true);
        $this->assertSame(3, $after['log_rows']);
        $this->assertSame(2, $after['rows_decrypted']);
        $this->assertSame(3, $after['fields_decrypted']);
        $this->assertSame('APR-0042', $after['approved']);
        $this->assertSame('rehearsal on a copy', $after['reason']);
        $this->assertSame(OperatorIdentity::name(), $after['operator']);
        foreach (['host', 'env', 'forced', 'db_user'] as $key) {
            $this->assertArrayHasKey($key, $after);
        }
        $rows = DB::table('audit_logs')->where('action', 'crew.pii_decrypted')->get();
        $this->assertEqualsCanonicalizing([$a, $b], $rows->pluck('entity_id')->all());
        $this->assertEqualsCanonicalizing(['license_no', 'id_number'], json_decode($rows->firstWhere('entity_id', $a)->after, true)['fields']);
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count(), 'every 022 row is stamped');

        $everything = $result['output'].implode('|', $messages).json_encode(DB::table('audit_logs')->get()).json_encode($this->logRows());
        foreach ([self::LICENSE, self::KTP, 'SIM-B1-0002'] as $secret) {
            $this->assertStringNotContainsString($secret, $everything);
        }
    }

    /** A live 022 log pair, as if 022 had encrypted that value. */
    private function logPair(string $id, string $field): void
    {
        DB::table('data_migration_log')->insert([
            'id' => (string) Str::uuid(), 'migration' => CrewPii::MIGRATION, 'entity_type' => CrewPii::ENTITY, 'entity_id' => $id,
            'field' => $field, 'old_value' => null, 'new_value' => json_encode(['encrypted' => true]), 'migrated_at' => now(), 'rolled_back_at' => null,
        ]);
    }

    public function test_decrypt_is_idempotent_leaves_plaintext_and_lists_undecryptable_values(): void
    {
        $stranger = (new Encrypter(random_bytes(32), config('app.cipher')))->encryptString('SIM-STRANGER');
        $a = $this->legacy();
        $this->migration()->migrate();
        $b = $this->legacy($stranger, null);
        $d = $this->legacy('SIM-PLAIN-AFTER', null);
        $this->logPair($b, 'license_no');
        $this->logPair($d, 'license_no');
        $gone = (string) Str::uuid();
        $this->logPair($gone, 'id_number');

        $first = $this->decrypt();

        $this->assertSame(0, $first['exit']);
        $this->assertSame(self::LICENSE, $this->raw($a, 'license_no'));
        $this->assertSame($stranger, $this->raw($b, 'license_no'));
        $this->assertSame('SIM-PLAIN-AFTER', $this->raw($d, 'license_no'));
        $this->assertStringContainsString("Crew member {$b} field license_no left alone", $first['output']);
        $this->assertStringNotContainsString('SIM-STRANGER', $first['output']);
        $after = json_decode(DB::table('audit_logs')->where('action', 'migration.022.decrypt')->sole()->after, true);
        $this->assertEqualsCanonicalizing([
            ['crew_member_id' => $b, 'field' => 'license_no', 'reason' => 'looks encrypted but does not decrypt with APP_KEY or APP_PREVIOUS_KEYS'],
            ['crew_member_id' => $gone, 'field' => 'id_number', 'reason' => 'the crew member no longer exists'],
        ], $after['skipped']);
        $this->assertSame(1, $after['fields_plaintext']);
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count());

        $audits = DB::table('audit_logs')->count();
        $second = $this->decrypt();
        $this->assertSame(0, $second['exit']);
        $this->assertStringContainsString('Nothing to decrypt', $second['output']);
        $this->assertSame($audits, DB::table('audit_logs')->count(), 'a no-op run writes no audit row');
    }

    public function test_decrypt_touches_only_what_022_encrypted(): void
    {
        // id_number had the cast before 022: this ciphertext was written by the application, 022 never touched it.
        $appKtp = Crypt::encryptString('3171999999999999');
        $a = $this->legacy('SIM-OLD', null);
        $b = $this->legacy('SIM-OLD-2', $appKtp);
        $this->migration()->migrate();
        $this->assertSame($appKtp, $this->raw($b, 'id_number'), 'migration leaves it alone');
        $late = CrewMember::factory()->create(['license_no' => 'SIM-LATE', 'id_number' => '3171000000000001']);   // written by the app after 022
        $lateRaw = [$this->raw($late->id, 'license_no'), $this->raw($late->id, 'id_number')];

        $this->assertSame(0, $this->decrypt()['exit']);

        $this->assertSame('SIM-OLD', $this->raw($a, 'license_no'));
        $this->assertSame('SIM-OLD-2', $this->raw($b, 'license_no'));
        $this->assertSame($appKtp, $this->raw($b, 'id_number'), 'app-encrypted id_number stays ciphertext');
        $this->assertSame($lateRaw, [$this->raw($late->id, 'license_no'), $this->raw($late->id, 'id_number')], 'a row written after 022 stays ciphertext');
        $this->assertSame('3171000000000001', $late->fresh()->id_number);
        $after = json_decode(DB::table('audit_logs')->where('action', 'migration.022.decrypt')->sole()->after, true);
        $this->assertSame(2, $after['fields_decrypted']);
        $this->assertSame(2, $after['log_rows']);
    }

    public function test_decrypt_chunks_by_crew_member(): void
    {
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $ids[] = $this->legacy(sprintf('SIM-%02d', $i), null);
        }
        $this->migration()->migrate();
        $command = $this->app->make(CrewPii::class);
        $command->chunkSize = 3;

        $report = $command->decrypt('APR-0042', 'chunk test');

        $this->assertSame(7, $report['fields_decrypted']);
        $this->assertSame(7, $report['log_rows']);
        $this->assertSame('SIM-06', $this->raw($ids[6], 'license_no'));
        $this->assertSame(7, DB::table('audit_logs')->where('action', 'crew.pii_decrypted')->count());
    }

    public function test_model_throws_on_a_plaintext_value_so_the_cast_and_022_ship_together(): void
    {
        $id = $this->legacy();

        $this->expectException(DecryptException::class);
        CrewMember::findOrFail($id)->license_no;
    }

    public function test_after_decrypt_the_running_release_cannot_read_and_the_command_says_what_to_do(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $result = $this->decrypt();

        $this->assertStringContainsString('migrate:rollback --step=1', $result['output']);
        $this->assertStringContainsString('deploy the previous release', $result['output']);
        $this->assertStringContainsString('php artisan up', $result['output']);
        try {
            CrewMember::findOrFail($id)->license_no;
            $this->fail('the strict cast must throw on the plaintext the decrypt wrote');
        } catch (DecryptException) {
            $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
        }
    }

    public function test_migration_logs_no_plaintext_in_any_log_message(): void
    {
        $this->legacy();
        $this->legacy('SIM-B1-0002', '3171234567890002');
        $messages = [];
        Event::listen(MessageLogged::class, function (MessageLogged $e) use (&$messages) {
            $messages[] = $e->message.json_encode($e->context);
        });

        $this->migration()->migrate();
        $this->migration()->migrate();
        $this->decrypt();
        $this->migration()->migrate();

        $this->assertNotEmpty($messages, 'the listener saw the migration log line');
        foreach ([self::LICENSE, self::KTP, 'SIM-B1-0002', '3171234567890002'] as $secret) {
            $this->assertStringNotContainsString($secret, implode('|', $messages));
        }
    }

    public function test_updated_at_is_untouched_by_migrate_and_decrypt(): void
    {
        $stamp = '2026-01-02 03:04:05';
        $id = $this->legacy(extra: ['updated_at' => $stamp]);

        $this->migration()->migrate();
        $this->assertSame($stamp, (string) $this->raw($id, 'updated_at'));

        $this->decrypt();
        $this->assertSame($stamp, (string) $this->raw($id, 'updated_at'));
    }

    public function test_confirmation_declined_changes_nothing(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();
        $cipher = $this->raw($id, 'license_no');
        $audits = DB::table('audit_logs')->count();

        $this->artisan('dms:crew-pii', ['--decrypt' => true, '--approved' => 'APR-0042', '--reason' => 'rehearsal'])
            ->expectsConfirmation('Decrypt crew license_no and id_number back to PLAINTEXT in the database?', 'no')
            ->assertExitCode(1);

        $this->assertSame($cipher, $this->raw($id, 'license_no'));
        $this->assertSame($audits, DB::table('audit_logs')->count());
        $this->assertNull($this->logRows()->first()->rolled_back_at);
    }

    public function test_reason_is_asked_when_missing_and_confirmation_accepted(): void
    {
        $id = $this->legacy();
        $this->migration()->migrate();

        $this->artisan('dms:crew-pii', ['--decrypt' => true, '--approved' => 'APR-0042'])
            ->expectsQuestion('Reason for the decrypt (recorded in the audit log; no personal data)', 'asked reason')
            ->expectsConfirmation('Decrypt crew license_no and id_number back to PLAINTEXT in the database?', 'yes')
            ->assertExitCode(0);

        $this->assertSame(self::LICENSE, $this->raw($id, 'license_no'));
        $this->assertSame('asked reason', json_decode(DB::table('audit_logs')->where('action', 'migration.022.decrypt')->sole()->after, true)['reason']);
    }

    /** @return array<string, array{string}> */
    public static function boundaryValues(): array
    {
        return [
            'multibyte' => ['SIM-ñ-日本-😀'],
            'whitespace only' => ['   '],
            'empty string' => [''],
            'exactly 40 chars' => [str_repeat('A', 40)],
            'longer than the old column' => [str_repeat('Ω', 120)],
            'valid base64 json, not a payload' => [base64_encode('{"a":1}')],
            'payload-shaped but not a real payload' => [base64_encode('{"iv":"a","value":"b","mac":"c"}')],
        ];
    }

    #[DataProvider('boundaryValues')]
    public function test_boundary_values_round_trip(string $value): void
    {
        $this->assertSame(CrewPii::PLAINTEXT, CrewPii::classify($value));
        $id = $this->legacy($value, null);

        $this->assertSame(1, $this->migration()->migrate()['fields']);
        $this->assertNotSame($value, $this->raw($id, 'license_no'));
        $this->assertSame($value, CrewMember::findOrFail($id)->license_no);

        $this->assertSame(0, $this->decrypt()['exit']);
        $this->assertSame($value, $this->raw($id, 'license_no'));
    }

    public function test_only_a_real_payload_shape_is_foreign(): void
    {
        $real = (new Encrypter(random_bytes(32), config('app.cipher')))->encryptString('x');
        $this->assertTrue(CrewPii::looksLikePayload($real));
        $this->assertSame(CrewPii::FOREIGN, CrewPii::classify($real));

        $parts = json_decode(base64_decode($real), true);
        foreach ([['iv' => 'AAAA'], ['mac' => 'zz'], ['value' => ''], ['value' => '***'], ['mac' => '']] as $change) {
            $this->assertFalse(CrewPii::looksLikePayload(base64_encode(json_encode($change + $parts))), json_encode($change));
        }
        $this->assertTrue(CrewPii::looksLikePayload(base64_encode(json_encode(['mac' => '', 'tag' => base64_encode('t')] + $parts))), 'AEAD payload with a tag');
    }

    /** @return array<string, array{array<string, string>, int}> */
    public static function pgSettings(): array
    {
        $quiet = ['log_statement' => 'none', 'log_min_duration_statement' => '-1', 'log_min_error_statement' => 'error', 'log_parameter_max_length' => '-1', 'log_parameter_max_length_on_error' => '0'];

        return [
            'quiet' => [$quiet, 0],
            'log_statement all' => [['log_statement' => 'all'] + $quiet, 1],
            'log_statement mod' => [['log_statement' => 'mod'] + $quiet, 1],
            'log_statement ddl' => [['log_statement' => 'ddl'] + $quiet, 0],
            'duration 0' => [['log_min_duration_statement' => '0'] + $quiet, 1],
            'duration 250' => [['log_min_duration_statement' => '250'] + $quiet, 1],
            'params on error' => [['log_parameter_max_length_on_error' => '-1'] + $quiet, 1],
            'params on error but error statements off' => [['log_parameter_max_length_on_error' => '-1', 'log_min_error_statement' => 'panic'] + $quiet, 0],
            'everything but parameters cut' => [['log_statement' => 'all', 'log_min_duration_statement' => '0', 'log_parameter_max_length' => '0'] + $quiet, 0],
            'all three' => [['log_statement' => 'all', 'log_min_duration_statement' => '0', 'log_parameter_max_length_on_error' => '64'] + $quiet, 3],
            'PostgreSQL 12 (settings missing), log_statement all' => [['log_statement' => 'all', 'log_min_duration_statement' => '-1', 'log_min_error_statement' => 'error'], 1],
        ];
    }

    /** @param  array<string, string>  $settings */
    #[DataProvider('pgSettings')]
    public function test_pg_logging_preflight_rules(array $settings, int $problems): void
    {
        $this->assertCount($problems, CrewPii::pgLoggingProblems($settings));
    }

    public function test_failed_decrypt_statement_does_not_leak_and_changes_nothing(): void
    {
        $a = $this->legacy();
        $this->migration()->migrate();
        $cipher = $this->raw($a, 'license_no');
        $this->blockUpdates();

        try {
            $result = $this->decrypt();
        } finally {
            $this->unblockUpdates();
        }

        $this->assertSame(1, $result['exit']);
        $this->assertStringContainsString($a, $result['output']);
        foreach ([self::LICENSE, self::KTP] as $secret) {
            $this->assertStringNotContainsString($secret, $result['output']);
        }
        $this->assertSame($cipher, $this->raw($a, 'license_no'));
        $this->assertNull($this->logRows()->first()->rolled_back_at);
    }

    public function test_status_prints_counts_only(): void
    {
        $this->legacy();
        $this->migration()->migrate();
        $this->legacy('SIM-PLAIN', null);

        $this->assertSame(0, Artisan::call('dms:crew-pii'));
        $output = Artisan::output();

        $this->assertStringContainsString('license_no null=0 encrypted=1 plaintext=1 undecryptable=0', $output);
        $this->assertStringContainsString('id_number  null=1 encrypted=1 plaintext=0 undecryptable=0', $output);
        foreach ([self::LICENSE, self::KTP, 'SIM-PLAIN'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_migration_and_command_agree_on_the_names(): void
    {
        $this->assertSame($this->migration()::NAME, CrewPii::MIGRATION);
        $this->assertSame($this->migration()::ENTITY, CrewPii::ENTITY);
        $casts = (new CrewMember)->getCasts();
        $this->assertEqualsCanonicalizing(CrewPii::FIELDS, array_keys(array_filter($casts, fn ($c) => $c === 'encrypted')));
    }
}
