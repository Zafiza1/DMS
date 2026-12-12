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
 *    rehearsal and for an emergency back-out). It decrypts ONLY what 022 encrypted: the (crew member, field)
 *    pairs of the live 022 rows of `data_migration_log` whose value still decrypts with APP_KEY or
 *    APP_PREVIOUS_KEYS. Values the application encrypted itself (id_number had the cast before 022, rows written
 *    after 022) stay ciphertext. One conditional UPDATE per row, chunked, one transaction, one advisory lock
 *    shared with the migration. The plaintext lives only in memory: never printed, logged, audited or put in an
 *    exception message. It stamps `rolled_back_at` on EVERY live 022 log row (DATABASE-SCHEMA 13.4), writes one
 *    `crew.pii_decrypted` audit row per crew member (ids and field names) and one `migration.022.decrypt` run
 *    row (operator, host, env, database user, approval reference, reason, counts, PostgreSQL log settings).
 *
 * Guards of --decrypt: outside local/testing the application must be in maintenance mode; `--approved` must be
 * an approval record reference APR-nnnn (FORMAT ONLY: the backend cannot look the record up; the reviewer checks
 * the reference in the audit row against the APR record afterwards); `--reason` is required, at most MAX_REASON
 * characters, no control characters; on PostgreSQL the server must not log bound parameters (log_statement,
 * log_min_duration_statement, log_parameter_max_length[_on_error]) unless `--accept-pg-logging` says the log is
 * protected; a confirmation unless `--force`.
 *
 * AFTER a decrypt the running release cannot read the data (the `encrypted` cast throws on plaintext): stay in
 * maintenance mode, `migrate:rollback --step=1`, deploy the previous release, then `php artisan up`.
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

    protected $signature = 'dms:crew-pii {--decrypt : Approved rollback of migration 022: decrypt back to plaintext} {--approved= : Approval record reference APR-nnnn (required with --decrypt; format only, checked afterwards against the APR record)} {--accept-pg-logging : Run although PostgreSQL may log bound parameters (the server log is protected)} {--reason= : Why (required with --decrypt, recorded in the audit log)} {--force : Do not ask for confirmation}';

    protected $description = 'Crew PII at rest: status counts of license_no and id_number; with --decrypt --approved=APR-nnnn --reason=... the audited, approved rollback of migration 022. Never prints a value.';

    /**
     * Encrypted: decrypts with APP_KEY or APP_PREVIOUS_KEYS. Foreign: a real Laravel payload (see looksLikePayload)
     * that does not decrypt. Plaintext: anything else. The decrypted text is discarded.
     */
    public static function classify(#[\SensitiveParameter] string $value): string
    {
        try {
            Crypt::decryptString($value);

            return self::ENCRYPTED;
        } catch (DecryptException) {
            // falls through to the shape test
        }

        return self::looksLikePayload($value) ? self::FOREIGN : self::PLAINTEXT;
    }

    /**
     * True only for the exact shape Laravel's Encrypter writes: base64 JSON with `iv` (the cipher's IV length once
     * decoded), a non-empty base64 `value`, and either a 64 hex character `mac` or an empty `mac` with a `tag`.
     * A short user-typed string can therefore never be mistaken for ciphertext (T-047 security review F4).
     */
    public static function looksLikePayload(#[\SensitiveParameter] string $value): bool
    {
        $json = base64_decode($value, true);
        $payload = ($json === false || $json === '') ? null : json_decode($json, true);
        if (! is_array($payload)) {
            return false;
        }
        foreach (['iv', 'value', 'mac'] as $key) {
            if (! isset($payload[$key]) || ! is_string($payload[$key])) {
                return false;
            }
        }
        $iv = base64_decode($payload['iv'], true);
        if ($iv === false || strlen($iv) !== (int) openssl_cipher_iv_length((string) config('app.cipher'))) {
            return false;
        }
        if ($payload['value'] === '' || base64_decode($payload['value'], true) === false) {
            return false;
        }
        if ($payload['mac'] === '') {
            return isset($payload['tag']) && is_string($payload['tag']) && $payload['tag'] !== '' && base64_decode($payload['tag'], true) !== false;
        }

        return (bool) preg_match('/^[0-9a-f]{64}$/', $payload['mac']);
    }

    /** The server settings that decide whether PostgreSQL writes bound parameters to its log. */
    public const PG_LOG_SETTINGS = ['log_statement', 'log_min_duration_statement', 'log_min_error_statement', 'log_parameter_max_length', 'log_parameter_max_length_on_error'];

    /**
     * Why PostgreSQL would log the plaintext this command binds (empty list: it would not). Missing settings
     * (PostgreSQL before 13) count as the old behaviour: parameters logged with statements, never on error.
     *
     * @param  array<string, string|null>  $settings  pg_settings values by name (log_min_duration_statement in ms)
     * @return list<string>
     */
    public static function pgLoggingProblems(array $settings): array
    {
        $paramsLogged = ($settings['log_parameter_max_length'] ?? '-1') !== '0';
        $onError = ($settings['log_parameter_max_length_on_error'] ?? '0') !== '0';
        $problems = [];
        if ($paramsLogged && in_array($settings['log_statement'] ?? 'none', ['all', 'mod'], true)) {
            $problems[] = "log_statement={$settings['log_statement']} logs every statement with its parameters (set log_statement=none or ddl and log_parameter_max_length=0)";
        }
        if ($paramsLogged && (int) ($settings['log_min_duration_statement'] ?? -1) >= 0) {
            $problems[] = "log_min_duration_statement={$settings['log_min_duration_statement']} logs slow statements with their parameters (set -1 or log_parameter_max_length=0)";
        }
        if ($onError && ! in_array($settings['log_min_error_statement'] ?? 'error', ['fatal', 'panic'], true)) {
            $problems[] = "log_parameter_max_length_on_error={$settings['log_parameter_max_length_on_error']} logs the parameters of a failing statement (set it to 0)";
        }

        return $problems;
    }

    /** @return array<string, string|null> */
    private function pgLogSettings(): array
    {
        $rows = DB::select('select name, setting from pg_settings where name in ('.implode(',', array_fill(0, count(self::PG_LOG_SETTINGS), '?')).')', self::PG_LOG_SETTINGS);

        return array_replace(array_fill_keys(self::PG_LOG_SETTINGS, null), array_column(array_map(fn ($r) => (array) $r, $rows), 'setting', 'name'));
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

        $audit = [];
        if (DB::getDriverName() === 'pgsql') {
            $settings = $this->pgLogSettings();
            $problems = self::pgLoggingProblems($settings);
            $accepted = (bool) $this->option('accept-pg-logging');
            if ($problems !== [] && ! $accepted) {
                $this->error('Refused: PostgreSQL would write the plaintext to its server log:');
                foreach ($problems as $problem) {
                    $this->error('  - '.$problem);
                }
                $this->error('Change the settings for the window (superuser, reload) or, when the server log is protected, pass --accept-pg-logging.');

                return self::FAILURE;
            }
            $audit = ['pg_logging' => $settings, 'pg_logging_accepted' => $problems !== [] && $accepted];
        }

        try {
            $report = $this->decrypt($approved, $reason, $forced, $audit);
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
        $this->warn('The running release cannot read this data (the `encrypted` cast throws on plaintext). Stay in maintenance mode: php artisan migrate:rollback --step=1, deploy the previous release (without the license_no cast), then php artisan up.');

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
     * @param  array<string, mixed>  $audit  extra keys for the run audit row
     * @return array{log_rows: int, rows_decrypted: int, fields_decrypted: int, fields_plaintext: int, fields_skipped: int, skipped: list<array{crew_member_id: string, field: string, reason: string}>}
     */
    public function decrypt(string $approved, string $reason, bool $forced = false, array $audit = []): array
    {
        return DB::transaction(function () use ($approved, $reason, $forced, $audit) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select('select pg_advisory_xact_lock(hashtext(?))', [self::LOCK]);
            }
            $runId = (string) Str::uuid();
            $now = now();
            $chunk = max(1, $this->chunkSize);
            $report = ['log_rows' => 0, 'rows_decrypted' => 0, 'fields_decrypted' => 0, 'fields_plaintext' => 0, 'fields_skipped' => 0, 'skipped' => []];
            $live = fn () => DB::table('data_migration_log')->where('migration', self::MIGRATION)->whereNull('rolled_back_at');
            $cap = intdiv((int) $live()->distinct()->count('entity_id'), $chunk) + 3;
            $last = null;
            $iterations = 0;

            while (true) {
                if (++$iterations > $cap) {
                    throw new RuntimeException('The decrypt loop did not finish within its iteration cap (cursor bug?); nothing was changed.');
                }
                // Chunk by crew member, so all log rows of one member are handled (and audited) together.
                $ids = $live()->when($last !== null, fn ($q) => $q->where('entity_id', '>', $last))
                    ->select('entity_id')->distinct()->orderBy('entity_id')->limit($chunk)->pluck('entity_id')->all();
                if ($ids === []) {
                    break;
                }
                $last = end($ids);
                $logs = $live()->whereIn('entity_id', $ids)->orderBy('entity_id')->orderBy('id')->get();
                $report['log_rows'] += $logs->count();

                $members = DB::table('crew_members')->whereIn('id', $ids)->select(['id', ...self::FIELDS]);
                $members = ($pg ? $members->lockForUpdate() : $members)->get()->keyBy('id');

                $old = [];
                $set = [];
                foreach ($logs as $log) {
                    $skip = $this->plan($log, $members->get($log->entity_id), $old, $set);
                    if ($skip === self::PLAINTEXT) {
                        $report['fields_plaintext']++;
                    } elseif ($skip !== null) {
                        $report['fields_skipped']++;
                        $report['skipped'][] = ['crew_member_id' => $log->entity_id, 'field' => $log->field, 'reason' => $skip];
                    }
                }

                $decrypted = [];
                foreach ($set as $id => $fields) {
                    $this->writeRow($id, $old[$id], $fields);
                    $decrypted[$id] = array_keys($fields);
                    $report['fields_decrypted'] += count($fields);
                }
                unset($old, $set);
                $report['rows_decrypted'] += count($decrypted);
                $this->auditDecrypted($decrypted, $now, $runId);

                // Every live 022 row read, also those skipped (DATABASE-SCHEMA 13.4: else 010 cannot be rolled back).
                $live()->whereIn('id', $logs->pluck('id')->all())->update(['rolled_back_at' => $now]);
            }

            if ($report['log_rows'] === 0) {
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
                ] + $audit),
                'created_at' => $now,
            ]);

            return $report;
        });
    }

    /**
     * Plans the decrypt of one log pair. Returns null when it is planned (into $old and $set by reference),
     * PLAINTEXT when the value is not ciphertext any more, else why it is left alone.
     *
     * @param  array<string, array<string, string>>  $old  crew member id => field => ciphertext
     * @param  array<string, array<string, string>>  $set  crew member id => field => plaintext
     */
    private function plan(object $log, ?object $member, array &$old, #[\SensitiveParameter] array &$set): ?string
    {
        if (! in_array($log->field, self::FIELDS, true)) {
            return "unknown log field {$log->field}";
        }
        if ($member === null) {
            return 'the crew member no longer exists';
        }
        $value = $member->{$log->field};
        if ($value === null) {
            return 'the value is NULL';
        }
        $kind = self::classify((string) $value);
        if ($kind === self::FOREIGN) {
            return 'looks encrypted but does not decrypt with APP_KEY or APP_PREVIOUS_KEYS';
        }
        if ($kind === self::PLAINTEXT) {
            return self::PLAINTEXT;
        }
        $old[$member->id][$log->field] = (string) $value;
        $set[$member->id][$log->field] = Crypt::decryptString((string) $value);

        return null;
    }

    /** One conditional UPDATE; the statement and its bindings are never shown (they hold the plaintext). */
    private function writeRow(string $id, array $old, #[\SensitiveParameter] array $set): void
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
