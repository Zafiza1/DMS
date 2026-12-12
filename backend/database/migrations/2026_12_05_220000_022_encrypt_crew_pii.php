<?php

use App\Console\Commands\CrewPii;
use App\Support\OperatorIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 022 (T-047, DATABASE-SCHEMA 13.4a, SECURITY-PLAN 6.3, SR-72, S7-06): encrypt crew PII at rest.
 *
 * Schema: `crew_members.license_no` varchar(40) becomes `text` on PostgreSQL (ciphertext is far longer than 40
 * characters; `id_number` is already text since 011). SQLite gets no DDL: its declared varchar length is not
 * enforced, and Laravel would rebuild the table (drop and recreate with foreign keys on), which is not worth the risk.
 *
 * Data: every non-NULL `license_no` / `id_number` that is still plaintext becomes `Crypt::encryptString(value)`,
 * exactly what the model `encrypted` cast writes and reads. Per row: one conditional UPDATE
 * (`WHERE id = ? AND col = <old value>` on SQLite; on PostgreSQL only `WHERE id = ?`, the row is already locked FOR UPDATE and a bound plaintext would reach the server log), the row count must be 1, the ciphertext is decrypted back and compared
 * before it is written, and a failing statement is rethrown WITHOUT the SQL (the bindings are the secret).
 * Chunks of CHUNK rows by id, one transaction, one PostgreSQL advisory lock shared with `dms:crew-pii`.
 *
 * Classification of a value (CrewPii::classify): it decrypts with APP_KEY or APP_PREVIOUS_KEYS -> already
 * encrypted, skipped (so a rotation in progress, T-048, is never blocked or double-wrapped); it is shaped like a
 * Laravel payload but does not decrypt (wrong or lost key) -> the whole migration is refused, nothing is written,
 * ids listed; anything else is plaintext and is encrypted (an empty string too, as the cast would).
 *
 * `data_migration_log` gets the crew member id and the field name only (old_value NULL, new_value a marker),
 * never a value; one `migration.022.encrypt` audit row holds the counts, operator, host, env and database user.
 * `updated_at` is not touched (this is not a user edit). Idempotent: a second run finds only ciphertext and writes
 * nothing; a run after the decrypt procedure encrypts again and revives the stamped log rows. Outside the local and
 * testing environments the data step refuses unless the application is in maintenance mode.
 *
 * Backups taken before 022 hold plaintext: list them in the deployment log and destroy them per the backup policy
 * once the result is verified (13.4a). Deploy the model cast and this migration together, in maintenance mode: the
 * `license_no` cast cannot read a plaintext value.
 *
 * Deploy: ship the model cast and run 022 TOGETHER in maintenance mode; the strict `encrypted` cast throws
 * DecryptException on a plaintext value (runbook: DATABASE-SCHEMA 13.4a).
 *
 * ROLLBACK: the data undo is the approved procedure `php artisan dms:crew-pii --decrypt --approved=APR-nnnn
 * --reason="..."` (maintenance mode, audited, plaintext never printed or logged); it stamps `rolled_back_at` on
 * every 022 log row. down() only guards: it throws, changing nothing, while live 022 log rows exist, and it never
 * shrinks the column back (text stays). Order: procedure, then migrate:rollback.
 */
return new class extends Migration
{
    public const NAME = '022_encrypt_crew_pii';

    public const ENTITY = 'crew_member';

    private const CHUNK = 200;

    public function up(): void
    {
        $this->widenLicenseColumn();
        $this->migrate();
    }

    private function widenLicenseColumn(): void
    {
        if (DB::getDriverName() !== 'pgsql' || Schema::getColumnType('crew_members', 'license_no') === 'text') {
            return;
        }
        Schema::table('crew_members', fn ($table) => $table->text('license_no')->nullable()->change());
    }

    /**
     * Encrypts the plaintext values. Idempotent.
     *
     * @return array{rows: int, fields: int, already_encrypted: int}
     */
    public function migrate(): array
    {
        if (! Schema::hasTable('crew_members') || ! Schema::hasColumn('crew_members', 'id_number')) {
            throw new RuntimeException('Migration 022 needs crew_members.id_number (migration 011).');
        }

        return DB::transaction(function () {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', [CrewPii::LOCK]);
            }

            $report = ['rows' => 0, 'fields' => 0, 'already_encrypted' => 0];
            $foreign = [];
            $guarded = false;
            $now = now();
            $last = null;
            $cap = intdiv((int) DB::table('crew_members')->count(), self::CHUNK) + 3;
            $iterations = 0;

            while (true) {
                if (++$iterations > $cap) {
                    throw new RuntimeException('Migration 022: the chunk loop did not finish within its iteration cap (cursor bug?); nothing was applied.');
                }
                $query = DB::table('crew_members')->select(['id', ...CrewPii::FIELDS])
                    ->where(fn ($q) => $q->whereNotNull('license_no')->orWhereNotNull('id_number'))
                    ->orderBy('id')->limit(self::CHUNK);
                if ($last !== null) {
                    $query->where('id', '>', $last);
                }
                $rows = ($pg ? $query->lockForUpdate() : $query)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $last = $rows->last()->id;

                $logEntries = [];
                foreach ($rows as $row) {
                    $old = [];
                    $set = [];
                    foreach (CrewPii::FIELDS as $field) {
                        $value = $row->{$field};
                        if ($value === null) {
                            continue;
                        }
                        $kind = CrewPii::classify((string) $value);
                        if ($kind === CrewPii::ENCRYPTED) {
                            $report['already_encrypted']++;
                        } elseif ($kind === CrewPii::FOREIGN) {
                            $foreign[] = "{$row->id}:{$field}";
                        } else {
                            $cipher = Crypt::encryptString((string) $value);
                            if (Crypt::decryptString($cipher) !== (string) $value) {
                                throw new RuntimeException("Migration 022: round trip check failed for crew member {$row->id} field {$field}; nothing was applied.");
                            }
                            $old[$field] = (string) $value;
                            $set[$field] = $cipher;
                        }
                    }
                    if ($set === []) {
                        continue;
                    }
                    if (! $guarded) {
                        if (! app()->environment(['local', 'testing']) && ! app()->isDownForMaintenance()) {
                            throw new RuntimeException('Migration 022 refused: crew PII needs encrypting but the application is not in maintenance mode (php artisan down first).');
                        }
                        $guarded = true;
                    }
                    $this->writeRow($row->id, $old, $set);
                    $report['rows']++;
                    $report['fields'] += count($set);
                    foreach (array_keys($set) as $field) {
                        $logEntries[] = [$row->id, $field];
                    }
                }
                $this->writeLog($logEntries, $now);
            }

            if ($foreign !== []) {
                $shown = implode(', ', array_slice($foreign, 0, 20));
                throw new RuntimeException('Migration 022 refused: '.count($foreign)." value(s) look encrypted but do not decrypt with APP_KEY or APP_PREVIOUS_KEYS (wrong or lost key?); nothing was applied. crew_member_id:field = {$shown}".(count($foreign) > 20 ? ', ...' : ''));
            }

            if ($report['rows'] > 0) {
                $this->audit($report, $now);
                Log::info('migration 022 encrypt_crew_pii', $report);
            }

            return $report;
        });
    }

    /** One conditional UPDATE; the statement and its bindings are never shown (they hold the plaintext). */
    private function writeRow(string $id, #[SensitiveParameter] array $old, #[SensitiveParameter] array $set): void
    {
        try {
            $update = DB::table('crew_members')->where('id', $id);
            // PostgreSQL: the row is locked FOR UPDATE in this transaction, and a bound plaintext predicate would reach
            // the server log (T-047 security review F3). SQLite has neither a row lock nor a server log.
            if (DB::getDriverName() !== 'pgsql') {
                $update->where(function ($q) use ($old) {
                    foreach ($old as $field => $value) {
                        $q->where($field, $value);
                    }
                });
            }
            $done = $update->update($set);
        } catch (Throwable) {
            throw new RuntimeException("Migration 022: the update of crew member {$id} failed (database error, statement not shown because it holds PII); nothing was applied.");
        }
        if ($done !== 1) {
            throw new RuntimeException("Migration 022: crew member {$id} changed {$done} rows, expected 1 (concurrent edit); nothing was applied.");
        }
    }

    /**
     * One log row per (crew member, field): id and field only. A row stamped by the decrypt procedure is revived.
     *
     * @param  list<array{string, string}>  $entries
     */
    private function writeLog(array $entries, $now): void
    {
        if ($entries === []) {
            return;
        }
        $insert = [];
        foreach ($entries as [$id, $field]) {
            $key = ['migration' => self::NAME, 'entity_type' => self::ENTITY, 'entity_id' => $id, 'field' => $field];
            $updated = DB::table('data_migration_log')->where($key)->update(['new_value' => json_encode(['encrypted' => true]), 'migrated_at' => $now, 'rolled_back_at' => null]);
            if ($updated === 0) {
                $insert[] = $key + [
                    'id' => (string) Str::uuid(), 'old_value' => null, 'new_value' => json_encode(['encrypted' => true]),
                    'migrated_at' => $now, 'rolled_back_at' => null,
                ];
            }
        }
        foreach (array_chunk($insert, 100) as $chunk) {
            DB::table('data_migration_log')->insert($chunk);
        }
    }

    private function audit(array $report, $now): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'migration.022.encrypt',
            'entity_type' => 'data_migration_log', 'entity_id' => null, 'before' => null,
            'after' => json_encode($report + [
                'operator' => OperatorIdentity::name(),
                'host' => gethostname() ?: 'unknown',
                'env' => app()->environment(),
                'db_user' => DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null,
            ]),
            'created_at' => $now,
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('data_migration_log')) {
            return;
        }
        if (DB::table('data_migration_log')->where('migration', self::NAME)->whereNull('rolled_back_at')->exists()) {
            throw new RuntimeException('Migration 022 down refused: data_migration_log holds live 022 rows. Run `php artisan dms:crew-pii --decrypt --approved=APR-nnnn --reason="..."` first.');
        }
    }
};
