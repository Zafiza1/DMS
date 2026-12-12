<?php

namespace App\Console\Commands;

use App\Support\OperatorIdentity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * T-042: rollback procedure of data migration 015 (requests; DATABASE-SCHEMA 13.2 and 13.4).
 *
 * Restores from the live 015 rows of `data_migration_log`, one conditional UPDATE per field, only what is still
 * as the migration left it; anything else is left alone and listed:
 *  - `status`: back to `submitted` only while the request is still `in_review` (a request validated, planned or
 *    returned since cannot go back, a destructive revert would corrupt later work).
 *  - `priority`: back to the logged priority only while it is still `urgent`.
 *  - `urgent_reason` / `urgent_reason_legacy`: set to NULL only while it still equals the migrated text.
 * `rolled_back_at` is stamped on EVERY live 015 log row read, including skipped ones (otherwise migration 010
 * cannot be rolled back, DATABASE-SCHEMA 13.4). Each restored request gets one `request.migration_reverted`
 * audit row (field names only) and the run one `migration.015.rollback` row with operator, host, forced flag,
 * reason and database user. Runs in chunks of `$chunkSize` requests inside one transaction.
 *
 * Guards: the application must be in maintenance mode and a reason is required. Idempotent: with no live log
 * rows it reports "nothing to roll back". Run it before `migrate:rollback`.
 */
class Migration015Rollback extends Command
{
    /** Same value as the `NAME` constant of migration 015 (a test keeps them equal). */
    public const MIGRATION = '015_request_data_migration';

    /** Requests per chunk (up to four log rows each; bind-limit safe on SQLite); tests may lower it. */
    public int $chunkSize = 200;

    /** Longest accepted --reason. */
    public const MAX_REASON = 500;

    /** Skipped entries kept in the run audit row (tests may lower it). */
    public int $maxSkippedAudited = 500;

    protected $signature = 'dms:migration-015-rollback {--force : Do not ask for confirmation} {--reason= : Why the rollback is run (required, recorded in the audit log)}';

    protected $description = 'Undo data migration 015: restore status, priority and urgent_reason of still-unchanged requests from data_migration_log, list the rest, stamp rolled_back_at on every log row. Needs maintenance mode and a reason.';

    public function handle(): int
    {
        if (! app()->isDownForMaintenance()) {
            $this->error('Refused: the application is not in maintenance mode, so users could edit requests while the rollback runs. Runbook: php artisan down, dms:migration-015-rollback, php artisan up.');

            return self::FAILURE;
        }

        $forced = (bool) $this->option('force');
        $reason = trim((string) $this->option('reason'));
        if ($reason === '' && ! $forced) {
            $reason = trim((string) $this->ask('Reason for the rollback (recorded in the audit log; no personal data)'));
        }
        if ($reason === '') {
            $this->error('Refused: --reason is required (it is recorded in the audit log).');

            return self::FAILURE;
        }
        if (mb_strlen($reason) > self::MAX_REASON || preg_match('/[\x00-\x1F\x7F]/', $reason)) {
            $this->error('Refused: --reason must be at most '.self::MAX_REASON.' characters and contain no control characters.');

            return self::FAILURE;
        }

        if (! $forced && ! $this->confirm('Roll back data migration 015 (request status, priority and urgent reason)?')) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        $report = $this->rollback($reason, $forced);

        if ($report['log_rows'] === 0) {
            $this->info('Nothing to roll back: no live 015 rows in data_migration_log.');

            return self::SUCCESS;
        }

        $this->info("Restored {$report['fields_restored']} field(s) on {$report['requests_restored']} request(s), left {$report['fields_skipped']} field(s) alone, stamped {$report['log_rows']} log row(s).");
        foreach (array_slice($report['skipped'], 0, 200) as $s) {
            $this->warn("Request {$s['request_id']} field {$s['field']} left alone: {$s['reason']}.");
        }
        if (count($report['skipped']) > 200) {
            $this->warn('... and '.(count($report['skipped']) - 200).' more left alone (all are in the returned report).');
        }

        return self::SUCCESS;
    }

    /**
     * @return array{log_rows: int, fields_restored: int, requests_restored: int, fields_skipped: int, skipped: list<array{request_id: string, field: string, reason: string}>}
     */
    public function rollback(?string $reason = null, bool $forced = false): array
    {
        return DB::transaction(function () use ($reason, $forced) {
            $lock = DB::getDriverName() === 'pgsql';
            if ($lock) {
                // Two rollback runs cannot overlap: the second waits, then finds nothing live.
                DB::select("select pg_advisory_xact_lock(hashtext('dms:migration-015-rollback'))");
            }
            $runId = (string) Str::uuid();
            $report = ['log_rows' => 0, 'fields_restored' => 0, 'requests_restored' => 0, 'fields_skipped' => 0, 'skipped' => []];
            $now = now();
            $last = null;

            while (true) {
                // Chunk by request, so all log rows of one request are handled (and audited) together.
                $ids = DB::table('data_migration_log')->where('migration', self::MIGRATION)->whereNull('rolled_back_at')
                    ->when($last !== null, fn ($q) => $q->where('entity_id', '>', $last))
                    ->select('entity_id')->distinct()->orderBy('entity_id')->limit(max(1, $this->chunkSize))->pluck('entity_id')->all();
                if ($ids === []) {
                    break;
                }
                $last = end($ids);
                $logs = DB::table('data_migration_log')->where('migration', self::MIGRATION)->whereNull('rolled_back_at')
                    ->whereIn('entity_id', $ids)->orderBy('entity_id')->orderBy('id')->get();
                $report['log_rows'] += $logs->count();

                $requests = DB::table('distribution_requests')->whereIn('id', $logs->pluck('entity_id')->unique()->all());
                $current = ($lock ? $requests->lockForUpdate() : $requests)->get(['id', 'status', 'priority', 'urgent_reason'])->keyBy('id');

                $restored = [];
                foreach ($logs as $log) {
                    $request = $current->get($log->entity_id);
                    $skip = $request === null ? 'the request no longer exists' : $this->restoreField($log, $request, $restored);
                    if ($skip !== null) {
                        $report['fields_skipped']++;
                        $report['skipped'][] = ['request_id' => $log->entity_id, 'field' => $log->field, 'reason' => $skip];
                    }
                }

                foreach ($restored as $fields) {
                    $report['fields_restored'] += count($fields);
                }
                $report['requests_restored'] += count($restored);
                $this->auditRestored($restored, $now, $runId);

                DB::table('data_migration_log')->whereIn('id', $logs->pluck('id')->all())->whereNull('rolled_back_at')->update(['rolled_back_at' => $now]);
            }

            if ($report['log_rows'] === 0) {
                return $report;
            }

            DB::table('audit_logs')->insert([
                'id' => $runId, 'actor_user_id' => null, 'action' => 'migration.015.rollback',
                'entity_type' => 'data_migration_log', 'entity_id' => null, 'before' => null,
                'after' => json_encode([
                    'log_rows' => $report['log_rows'],
                    'fields_restored' => $report['fields_restored'],
                    'requests_restored' => $report['requests_restored'],
                    'fields_skipped' => $report['fields_skipped'],
                    'skipped' => array_slice($report['skipped'], 0, $this->maxSkippedAudited),
                    'skipped_truncated' => count($report['skipped']) > $this->maxSkippedAudited,
                    'operator' => OperatorIdentity::name(),
                    'host' => gethostname() ?: 'unknown',
                    'forced' => $forced,
                    'reason' => $reason,
                    'env' => app()->environment(),
                    'db_user' => DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null,
                ]),
                'created_at' => $now,
            ]);

            return $report;
        });
    }

    /**
     * One conditional UPDATE for one log row. Returns null when restored (or nothing to restore), else why it was left alone.
     *
     * @param  array<string, list<string>>  $restored  request id => restored field names (by reference)
     */
    private function restoreField(object $log, object $request, array &$restored): ?string
    {
        $old = json_decode((string) $log->old_value, true) ?? [];
        $new = json_decode((string) $log->new_value, true) ?? [];
        $table = fn () => DB::table('distribution_requests')->where('id', $request->id);

        switch ($log->field) {
            case 'status':
                if ($request->status !== ($new['status'] ?? null)) {
                    return "status is {$request->status} now, not {$new['status']}";
                }
                $done = $table()->where('status', $new['status'])->update(['status' => $old['status']]);
                break;
            case 'priority':
                if (($old['priority'] ?? null) === ($new['priority'] ?? null)) {
                    return null; // the migration did not change it, nothing to restore
                }
                if ($request->priority !== ($new['priority'] ?? null)) {
                    return "priority is {$request->priority} now, not {$new['priority']}";
                }
                $done = $table()->where('priority', $new['priority'])->update(['priority' => $old['priority']]);
                break;
            case 'urgent_reason':
            case 'urgent_reason_legacy':
                $migrated = $new['urgent_reason'] ?? null;
                if ($migrated === null || $request->urgent_reason !== $migrated) {
                    return 'urgent_reason was edited since the migration';
                }
                $done = $table()->where('urgent_reason', $migrated)->update(['urgent_reason' => null]);
                break;
            default:
                return "unknown log field {$log->field}";
        }

        if ($done !== 1) {
            return 'changed concurrently';
        }
        $restored[$request->id][] = $log->field;

        return null;
    }

    /** @param  array<string, list<string>>  $restored */
    private function auditRestored(array $restored, $now, string $runId): void
    {
        foreach (array_chunk($restored, 100, true) as $chunk) {
            $rows = [];
            foreach ($chunk as $id => $fields) {
                $rows[] = [
                    'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'request.migration_reverted',
                    'entity_type' => 'distribution_request', 'entity_id' => $id,
                    'before' => null, 'after' => json_encode(['restored_fields' => $fields, 'run_id' => $runId]), 'created_at' => $now,
                ];
            }
            DB::table('audit_logs')->insert($rows);
        }
    }
}
