<?php

namespace App\Console\Commands;

use App\Support\OperatorIdentity;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * T-047: crew PII at rest (DATABASE-SCHEMA 13.4a, SECURITY-PLAN 6.3, SR-72). Companion of migration 022.
 *
 *  - `dms:crew-pii` (no flag): read-only status, per column the number of NULL, encrypted, plaintext and
 *    undecryptable values. Counts only, never a value. Safe at any time; use it to verify 022.
 *  - `dms:crew-pii --decrypt --approved=APR-nnnn --reason="..."`: the APPROVED rollback of 022 (it exists for
 *    rehearsal and for an emergency back-out). Decrypts every value that decrypts with APP_KEY or
 *    APP_PREVIOUS_KEYS back to plaintext in the same column, one conditional UPDATE per row, chunked, one
 *    transaction, one advisory lock shared with the migration. The plaintext lives only in memory: it is never
 *    printed, logged, audited or put in an exception message (a failing statement is rethrown without its SQL).
 *    It stamps `rolled_back_at` on EVERY live 022 row of `data_migration_log` (DATABASE-SCHEMA 13.4: otherwise
 *    010 cannot be rolled back), writes one `crew.pii_decrypted` audit row per crew member (ids and field names)
 *    and one `migration.022.decrypt` run row (operator, host, env, database user, approval reference, reason,
 *    counts). Values that are already plaintext are left as they are; values that look encrypted but do not
 *    decrypt are left alone and listed by id and field.
 *
 * Guards of --decrypt: outside the local and testing environments the application must be in maintenance mode;
 * `--approved` must be an approval record reference (APR-nnnn: the docs define no other form of "approved", and
 * the backend cannot look the record up, so the reference is recorded in the audit row for the reviewer);
 * `--reason` is required, at most MAX_REASON characters, no control characters; a confirmation unless `--force`.
 * Run it before `migrate:rollback`; migrate again afterwards to encrypt anew.
 */
class CrewPii extends Command
{
    /** Same value as the `NAME` constant of migration 022 (a test keeps them equal). */
    public const MIGRATION = '022_encrypt_crew_pii';

    public const ENTITY = 'crew_member';

    /** The encrypted columns (the `encrypted` casts of CrewMember; T-048 derives its list from the casts). */
    public const FIELDS = ['license_no', 'id_number'];

    /** Advisory lock key, shared by the migration and this command. */
    public const LOCK = 'dms:crew-pii';

    public const MAX_REASON = 500;

    public const ENCRYPTED = 'encrypted';

    public const PLAINTEXT = 'plaintext';

    public const FOREIGN = 'foreign';

    /** Crew members per chunk; tests may lower it. */
    public int $chunkSize = 200;

    /** Undecryptable entries kept in the run audit row. */
    public int $maxSkippedAudited = 500;

    protected $signature = 'dms:crew-pii {--decrypt : Approved rollback of migration 022: decrypt back to plaintext} {--approved= : Approval record reference, APR-nnnn (required with --decrypt)} {--reason= : Why (required with --decrypt, recorded in the audit log)} {--force : Do not ask for confirmation}';

    protected $description = 'Crew PII at rest: status counts of license_no and id_number; with --decrypt --approved=APR-nnnn --reason=... the audited, approved rollback of migration 022. Never prints a value.';

    /**
     * Encrypted: decrypts with APP_KEY or APP_PREVIOUS_KEYS. Foreign: shaped like a Laravel payload (base64 JSON
     * with iv, value and mac) but does not decrypt. Plaintext: anything else. The decrypted text is discarded.
     */
    public static function classify(string $value): string
    {
        try {
            Crypt::decryptString($value);

            return self::ENCRYPTED;
        } catch (DecryptException) {
            // falls through to the shape test
        }
        $json = base64_decode($value, true);
        $payload = $json === false ? null : json_decode($json, true);

        return is_array($payload) && isset($payload['iv'], $payload['value'], $payload['mac']) ? self::FOREIGN : self::PLAINTEXT;
    }

    public function handle(): int
    {
        if (! $this->option('decrypt')) {
            return $this->status();
        }

        if (! app()->environment(['local', 'testing']) && ! app()->isDownForMaintenance()) {
            $this->error('Refused: the application is not in maintenance mode, so crew records could change while plaintext is written. Runbook: php artisan down, dms:crew-pii --decrypt, php artisan up.');

            return self::FAILURE;
        }

        $approved = trim((string) $this->option('approved'));
        if (! preg_match('/^APR-\d{4}$/', $approved)) {
            $this->error('Refused: --decrypt needs --approved=APR-nnnn, the approval record that allows writing crew PII back as plaintext.');

            return self::FAILURE;
        }

        $forced = (bool) $this->option('force');
        $reason = trim((string) $this->option('reason'));
        if ($reason === '' && ! $forced) {
            $reason = trim((string) $this->ask('Reason for the decrypt (recorded in the audit log; no personal data)'));
        }
        if ($reason === '') {
            $this->error('Refused: --reason is required (it is recorded in the audit log).');

            return self::FAILURE;
        }
        if (mb_strlen($reason) > self::MAX_REASON || preg_match('/[\x00-\x1F\x7F]/', $reason)) {
            $this->error('Refused: --reason must be at most '.self::MAX_REASON.' characters and contain no control characters.');

            return self::FAILURE;
        }

        if (! $forced && ! $this->confirm('Decrypt crew license_no and id_number back to PLAINTEXT in the database?')) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        try {
            $report = $this->decrypt($approved, $reason, $forced);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($report['log_rows'] === 0 && $report['fields_decrypted'] === 0) {
            $this->info('Nothing to decrypt: no encrypted value and no live 022 rows in data_migration_log.');

            return self::SUCCESS;
        }

        $this->info("Decrypted {$report['fields_decrypted']} field(s) on {$report['rows_decrypted']} crew member(s), left {$report['fields_plaintext']} plaintext field(s) as they are, skipped {$report['fields_skipped']} undecryptable field(s), stamped {$report['log_rows']} log row(s).");
        foreach (array_slice($report['skipped'], 0, 200) as $s) {
            $this->warn("Crew member {$s['crew_member_id']} field {$s['field']} left alone: {$s['reason']}.");
        }
        if (count($report['skipped']) > 200) {
            $this->warn('... and '.(count($report['skipped']) - 200).' more left alone.');
        }

        return self::SUCCESS;
    }

    private function status(): int
    {
        $this->info('Crew PII at rest (counts only):');
        foreach (self::FIELDS as $field) {
            $counts = ['null' => 0, self::ENCRYPTED => 0, self::PLAINTEXT => 0, self::FOREIGN => 0];
            DB::table('crew_members')->select($field)->orderBy('id')->chunk(max(1, $this->chunkSize), function ($rows) use ($field, &$counts) {
                foreach ($rows as $row) {
                    $counts[$row->{$field} === null ? 'null' : self::classify((string) $row->{$field})]++;
                }
            }, 'id');
            $this->line(sprintf('  %-10s null=%d encrypted=%d plaintext=%d undecryptable=%d', $field, $counts['null'], $counts[self::ENCRYPTED], $counts[self::PLAINTEXT], $counts[self::FOREIGN]));
        }

        return self::SUCCESS;
    }

    /**
     * @return array{log_rows: int, rows_decrypted: int, fields_decrypted: int, fields_plaintext: int, fields_skipped: int, skipped: list<array{crew_member_id: string, field: string, reason: string}>}
     */
    public function decrypt(string $approved, string $reason, bool $forced = false): array
    {
        return DB::transaction(function () use ($approved, $reason, $forced) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', [self::LOCK]);
            }
            $runId = (string) Str::uuid();
            $now = now();
            $report = ['log_rows' => 0, 'rows_decrypted' => 0, 'fields_decrypted' => 0, 'fields_plaintext' => 0, 'fields_skipped' => 0, 'skipped' => []];
            $last = null;

            while (true) {
                $query = DB::table('crew_members')->select(['id', ...self::FIELDS])
                    ->where(fn ($q) => $q->whereNotNull('license_no')->orWhereNotNull('id_number'))
                    ->orderBy('id')->limit(max(1, $this->chunkSize));
                if ($last !== null) {
                    $query->where('id', '>', $last);
                }
                $rows = ($pg ? $query->lockForUpdate() : $query)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $last = $rows->last()->id;

                $decrypted = [];
                foreach ($rows as $row) {
                    $old = [];
                    $set = [];
                    foreach (self::FIELDS as $field) {
                        $value = $row->{$field};
                        if ($value === null) {
                            continue;
                        }
                        $kind = self::classify((string) $value);
                        if ($kind === self::PLAINTEXT) {
                            $report['fields_plaintext']++;
                        } elseif ($kind === self::FOREIGN) {
                            $report['fields_skipped']++;
                            $report['skipped'][] = ['crew_member_id' => $row->id, 'field' => $field, 'reason' => 'looks encrypted but does not decrypt with APP_KEY or APP_PREVIOUS_KEYS'];
                        } else {
                            $old[$field] = (string) $value;
                            $set[$field] = Crypt::decryptString((string) $value);
                        }
                    }
                    if ($set === []) {
                        continue;
                    }
                    $this->writeRow($row->id, $old, $set);
                    $decrypted[$row->id] = array_keys($set);
                    $report['fields_decrypted'] += count($set);
                }
                $report['rows_decrypted'] += count($decrypted);
                $this->auditDecrypted($decrypted, $now, $runId);
            }

            // Every live 022 row, also of members that are gone or whose value was skipped (DATABASE-SCHEMA 13.4).
            $report['log_rows'] = DB::table('data_migration_log')->where('migration', self::MIGRATION)->whereNull('rolled_back_at')
                ->update(['rolled_back_at' => $now]);

            if ($report['log_rows'] === 0 && $report['fields_decrypted'] === 0) {
                return $report;
            }

            DB::table('audit_logs')->insert([
                'id' => $runId, 'actor_user_id' => null, 'action' => 'migration.022.decrypt',
                'entity_type' => 'data_migration_log', 'entity_id' => null, 'before' => null,
                'after' => json_encode([
                    'log_rows' => $report['log_rows'],
                    'rows_decrypted' => $report['rows_decrypted'],
                    'fields_decrypted' => $report['fields_decrypted'],
                    'fields_plaintext' => $report['fields_plaintext'],
                    'fields_skipped' => $report['fields_skipped'],
                    'skipped' => array_slice($report['skipped'], 0, $this->maxSkippedAudited),
                    'skipped_truncated' => count($report['skipped']) > $this->maxSkippedAudited,
                    'approved' => $approved,
                    'operator' => OperatorIdentity::name(),
                    'host' => gethostname() ?: 'unknown',
                    'forced' => $forced,
                    'reason' => $reason,
                    'env' => app()->environment(),
                    'db_user' => $pg ? DB::selectOne('select current_user as u')->u : null,
                ]),
                'created_at' => $now,
            ]);

            return $report;
        });
    }

    /** One conditional UPDATE; the statement and its bindings are never shown (they hold the plaintext). */
    private function writeRow(string $id, array $old, array $set): void
    {
        try {
            $done = DB::table('crew_members')->where('id', $id)->where(function ($q) use ($old) {
                foreach ($old as $field => $value) {
                    $q->where($field, $value);
                }
            })->update($set);
        } catch (Throwable) {
            throw new RuntimeException("The update of crew member {$id} failed (database error, statement not shown because it holds PII); nothing was changed.");
        }
        if ($done !== 1) {
            throw new RuntimeException("Crew member {$id} changed {$done} rows, expected 1 (concurrent edit); nothing was changed.");
        }
    }

    /** @param  array<string, list<string>>  $decrypted  crew member id => field names */
    private function auditDecrypted(array $decrypted, $now, string $runId): void
    {
        foreach (array_chunk($decrypted, 100, true) as $chunk) {
            $rows = [];
            foreach ($chunk as $id => $fields) {
                $rows[] = [
                    'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'crew.pii_decrypted',
                    'entity_type' => 'crew_member', 'entity_id' => $id,
                    'before' => null, 'after' => json_encode(['fields' => $fields, 'run_id' => $runId]), 'created_at' => $now,
                ];
            }
            DB::table('audit_logs')->insert($rows);
        }
    }
}
