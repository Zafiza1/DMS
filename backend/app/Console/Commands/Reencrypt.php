<?php

namespace App\Console\Commands;

use App\Support\Encryption\EncryptedColumns;
use App\Support\Encryption\ReencryptRefused;
use App\Support\OperatorIdentity;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * T-048: APP_KEY rotation step 3 (SECURITY-PLAN 6.3, SR-31, SR-72). After the new APP_KEY is set and the old one is
 * moved to APP_PREVIOUS_KEYS, `dms:reencrypt` rewrites every encrypted column under the new key. The column list
 * is derived from the model casts (EncryptedColumns), never hard-coded.
 *
 *  - `dms:reencrypt --check`: read-only. Counts per column how many values are under the current key, under a
 *    previous key and undecryptable; exit code 1 while any value is not under the current key (use it to verify).
 *  - `dms:reencrypt`: per column, chunked by primary key, ONE transaction and one advisory lock. A value that
 *    already decrypts with the current key alone is skipped (idempotent, a re-run changes nothing). A value that
 *    decrypts only with a previous key is rewritten by one conditional UPDATE (`WHERE id = ? AND column = <old>`),
 *    so a concurrent edit aborts the run instead of being overwritten; any failure rolls everything back. A value
 *    that decrypts with no key (or is not a payload) stops the run before the first write: the run changes nothing
 *    and the ids are listed.
 *
 * Plain DB statements bypass the models (no events, no `updated_at`, no mass assignment). The table triggers of
 * migration 021 guard other tables; `crew_members` and `erp_connections` are not column-guarded and `dms_app`
 * holds UPDATE on both, but the command is a maintenance procedure: run it with the owner credentials like the
 * other rewriters (deploy/db/README.md). Outside local/testing the application must be in maintenance mode.
 *
 * Never printed, logged or audited: plaintext and ciphertext. Output and audit carry table, column, counts and ids.
 */
class Reencrypt extends Command
{
    /** Same key as dms:crew-pii and migration 022: a rotation and a PII decrypt must never overlap (T-048 F4). */
    public const LOCK = CrewPii::LOCK;

    public const ACTION = 'key.reencrypted';

    /** Rows per chunk; tests may lower it. */
    public int $chunkSize = 200;

    /** Ids listed in the output and audit row per kind. */
    public int $maxIdsListed = 200;

    protected $signature = 'dms:reencrypt {--check : Read-only: count the values per key, change nothing} {--force : Do not ask for confirmation}';

    protected $description = 'APP_KEY rotation: rewrite every encrypted column (derived from the model casts) under the current key. Idempotent. Never prints a value.';

    public function handle(): int
    {
        $check = (bool) $this->option('check');
        if (! $check) {
            if (! app()->environment(['local', 'testing']) && ! app()->isDownForMaintenance()) {
                $this->error('Refused: the application is not in maintenance mode, so rows could change while they are rewritten. Runbook: php artisan down, dms:reencrypt, php artisan up.');

                return self::FAILURE;
            }
            if (! $this->option('force') && ! $this->confirm('Re-encrypt every encrypted column under the current APP_KEY?')) {
                $this->warn('Aborted, nothing changed.');

                return self::FAILURE;
            }
        }

        if (! $check && DB::getDriverName() === 'pgsql') {
            foreach (CrewPii::pgLoggingProblems($this->pgLogSettings()) as $problem) {
                $this->warn('PostgreSQL logging notice (only ciphertext is bound, never plaintext): '.$problem);
            }
        }

        try {
            $report = $this->rotate($check);
        } catch (ReencryptRefused $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            // The raw message can hold SQL, bound values or ciphertext: print the class only (T-048 F5).
            $this->error('dms:reencrypt failed ('.$e::class.'); everything was rolled back. The message is not shown because it may contain statements or values.');

            return self::FAILURE;
        }

        foreach ($report['columns'] as $c) {
            $this->line(sprintf('  %-28s null=%d current=%d %s=%d undecryptable=%d', $c['table'].'.'.$c['column'], $c['null'], $c['current'], $check ? 'old' : 'rewritten', $c['old'], count($c['undecryptable'])));
        }
        foreach ($report['columns'] as $c) {
            foreach (array_slice($c['undecryptable'], 0, $this->maxIdsListed) as $id) {
                $this->warn("{$c['table']}.{$c['column']} row {$id}: not decryptable with APP_KEY or APP_PREVIOUS_KEYS.");
            }
            if (count($c['undecryptable']) > $this->maxIdsListed) {
                $this->warn("{$c['table']}.{$c['column']}: ... and ".(count($c['undecryptable']) - $this->maxIdsListed).' more.');
            }
        }

        if ($report['undecryptable'] > 0) {
            $this->error($check ? 'Some values cannot be decrypted.' : 'Refused: some values cannot be decrypted; nothing was changed. Restore the missing key into APP_PREVIOUS_KEYS or fix the rows, then run again.');

            return self::FAILURE;
        }
        if ($check) {
            if ($report['old'] > 0) {
                $this->warn("{$report['old']} value(s) are still under a previous key: run dms:reencrypt.");

                return self::FAILURE;
            }
            $this->info('Every encrypted value is under the current key.');

            return self::SUCCESS;
        }
        $this->info("Re-encrypted {$report['old']} value(s) in {$report['rows']} row(s); {$report['current']} were already under the current key.");

        return self::SUCCESS;
    }

    /**
     * @return array{old: int, current: int, rows: int, undecryptable: int, columns: list<array<string, mixed>>}
     */
    public function rotate(bool $check): array
    {
        $columns = EncryptedColumns::discover();
        $current = new Encrypter(Crypt::getKey(), (string) config('app.cipher'));

        return DB::transaction(function () use ($check, $columns, $current) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg && ! $check && ! DB::selectOne('select pg_try_advisory_xact_lock(hashtext(?)) as ok', [self::LOCK])->ok) {
                throw new ReencryptRefused('Refused: another dms:reencrypt or dms:crew-pii run (or migration 022) holds the lock. Nothing was changed.');
            }

            // Pass 1 (read only): classify every value; stop before the first write when any is undecryptable.
            $report = ['old' => 0, 'current' => 0, 'rows' => 0, 'undecryptable' => 0, 'columns' => []];
            $todo = [];
            foreach ($columns as $c) {
                $stats = ['table' => $c['table'], 'column' => $c['column'], 'null' => 0, 'current' => 0, 'old' => 0, 'undecryptable' => []];
                $this->chunk($c, function ($rows) use ($c, $current, &$stats, &$todo) {
                    foreach ($rows as $row) {
                        $value = $row->{$c['column']};
                        if ($value === null) {
                            $stats['null']++;
                        } elseif ($this->decrypts($current, (string) $value)) {
                            $stats['current']++;
                        } elseif ($this->decrypts(Crypt::getFacadeRoot(), (string) $value)) {
                            $stats['old']++;
                            $todo[$c['table'].'.'.$c['column']][] = $row->{$c['key']};
                        } else {
                            $stats['undecryptable'][] = (string) $row->{$c['key']};
                        }
                    }
                });
                $report['old'] += $stats['old'];
                $report['current'] += $stats['current'];
                $report['undecryptable'] += count($stats['undecryptable']);
                $report['columns'][] = $stats;
            }
            if ($check || $report['undecryptable'] > 0 || $report['old'] === 0) {
                return $report;
            }

            // Pass 2: rewrite, chunk by chunk, one conditional UPDATE per value.
            $rowsTouched = [];
            foreach ($columns as $c) {
                $ids = $todo[$c['table'].'.'.$c['column']] ?? [];
                foreach (array_chunk($ids, max(1, $this->chunkSize)) as $chunk) {
                    $rows = DB::table($c['table'])->whereIn($c['key'], $chunk)->select([$c['key'], $c['column']])->when($pg, fn ($q) => $q->lockForUpdate())->get();
                    if ($rows->count() !== count($chunk)) {
                        throw new ReencryptRefused("{$c['table']}.{$c['column']}: a row disappeared during the run (concurrent delete); nothing was changed.");
                    }
                    foreach ($rows as $row) {
                        $this->rewrite($c, $row->{$c['key']}, (string) $row->{$c['column']});
                        $rowsTouched[$c['table'].'#'.$row->{$c['key']}] = true;
                    }
                }
            }
            $report['rows'] = count($rowsTouched);

            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => self::ACTION,
                'entity_type' => 'encryption_key', 'entity_id' => null, 'before' => null,
                'after' => json_encode([
                    'values_rewritten' => $report['old'], 'values_already_current' => $report['current'], 'rows' => $report['rows'],
                    'columns' => array_map(fn ($s) => ['table' => $s['table'], 'column' => $s['column'], 'rewritten' => $s['old'], 'current' => $s['current'], 'null' => $s['null']], $report['columns']),
                    'operator' => OperatorIdentity::name(), 'host' => gethostname() ?: 'unknown', 'env' => app()->environment(),
                    'db_user' => $pg ? DB::selectOne('select current_user as u')->u : null,
                ]),
                'created_at' => now(),
            ]);

            return $report;
        });
    }

    /** @param array{table: string, key: string, column: string} $c */
    private function chunk(array $c, callable $each): void
    {
        $last = null;
        while (true) {
            $query = DB::table($c['table'])->select([$c['key'], $c['column']])->orderBy($c['key'])->limit(max(1, $this->chunkSize))
                ->when($last !== null, fn ($q) => $q->where($c['key'], '>', $last));
            $rows = $query->get();
            if ($rows->isEmpty()) {
                return;
            }
            $each($rows);
            $next = $rows->last()->{$c['key']};
            if ($next === $last) {
                throw new ReencryptRefused("{$c['table']}.{$c['column']}: the key cursor did not advance (the same page was read twice); stopped. Nothing was changed.");
            }
            $last = $next;
        }
    }

    /** True when the encrypter decrypts the value; the plaintext is discarded at once. */
    private function decrypts(object $encrypter, #[\SensitiveParameter] string $value): bool
    {
        try {
            $encrypter->decryptString($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    /** One conditional UPDATE; the bindings (ciphertext) and the driver message are never shown. */
    private function rewrite(array $c, mixed $id, #[\SensitiveParameter] string $old): void
    {
        try {
            $new = Crypt::encryptString(Crypt::decryptString($old));
            $done = DB::table($c['table'])->where($c['key'], $id)->where($c['column'], $old)->update([$c['column'] => $new]);
        } catch (Throwable $e) {
            throw new ReencryptRefused("The rewrite of {$c['table']}.{$c['column']} row {$id} failed (".$e::class.'; message not shown because it may hold values); nothing was changed.');
        }
        if ($done !== 1) {
            throw new ReencryptRefused("{$c['table']}.{$c['column']} row {$id} changed {$done} rows, expected 1 (concurrent edit); nothing was changed.");
        }
    }

    /** @return array<string, string|null> */
    private function pgLogSettings(): array
    {
        $rows = DB::select('select name, setting from pg_settings where name in ('.implode(',', array_fill(0, count(CrewPii::PG_LOG_SETTINGS), '?')).')', CrewPii::PG_LOG_SETTINGS);

        return array_replace(array_fill_keys(CrewPii::PG_LOG_SETTINGS, null), array_column(array_map(fn ($r) => (array) $r, $rows), 'setting', 'name'));
    }
}
