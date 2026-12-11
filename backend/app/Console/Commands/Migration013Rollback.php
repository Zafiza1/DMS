<?php

namespace App\Console\Commands;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-041: rollback procedure of data migration 013 (stops to locations; DATABASE-SCHEMA 13.1 and 13.4).
 *
 * 1. Every logged stop that still points at the location 013 gave it goes back to `location_id = NULL`, with a
 *    conditional UPDATE (`WHERE id = ? AND location_id = <expected>`). A stop that was re-pointed since (or
 *    concurrently), or deleted, is not touched and is listed.
 * 2. Only the locations named in the live 013 log rows are candidates. A candidate that nothing references and
 *    that was not edited is deleted with one guarded statement; referenced, edited or concurrently referenced
 *    ones are kept and listed.
 * 3. `rolled_back_at` is stamped on EVERY live 013 log row read, including skipped ones, otherwise migration
 *    010 cannot be rolled back (its down() refuses live log rows).
 *
 * Guards (security review F1): the application must be in maintenance mode, a reason is required, and the
 * audit row records operator, host, forced flag, reason and the database user. Idempotent: with no live log
 * rows it reports "nothing to roll back". Run it before `migrate:rollback`.
 */
class Migration013Rollback extends Command
{
    /** Same value as the `NAME` constant of migration 013 (a test keeps them equal). */
    public const MIGRATION = '013_locations_from_request_stops';

    /** Bind-limit safe chunk for whereIn lookups and stamps (SQLite allows 999 variables); tests may lower it. */
    public int $chunkSize = 500;

    protected $signature = 'dms:migration-013-rollback {--force : Do not ask for confirmation} {--reason= : Why the rollback is run (required, recorded in the audit log)}';

    protected $description = 'Undo data migration 013: restore stops to location_id NULL from data_migration_log, delete unreferenced migrated locations, keep and list referenced ones, stamp rolled_back_at on every log row. Needs maintenance mode and a reason.';

    public function handle(): int
    {
        if (! app()->isDownForMaintenance()) {
            $this->error('Refused: the application is not in maintenance mode, so users could create stops while the rollback runs. Runbook: php artisan down, dms:migration-013-rollback, php artisan up.');

            return self::FAILURE;
        }

        $forced = (bool) $this->option('force');
        $reason = trim((string) $this->option('reason'));
        if ($reason === '' && ! $forced) {
            $reason = trim((string) $this->ask('Reason for the rollback (recorded in the audit log)'));
        }
        if ($reason === '') {
            $this->error('Refused: --reason is required (it is recorded in the audit log).');

            return self::FAILURE;
        }

        if (! $forced && ! $this->confirm('Roll back data migration 013 (stops to locations)?')) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        $report = $this->rollback($reason, $forced);

        if ($report['log_rows'] === 0) {
            $this->info('Nothing to roll back: no live 013 rows in data_migration_log.');

            return self::SUCCESS;
        }

        $this->info("Restored {$report['stops_restored']} stop(s) to location_id NULL, deleted {$report['locations_deleted']} location(s), stamped {$report['log_rows']} log row(s).");
        foreach ($report['stops_skipped'] as $s) {
            $this->warn("Stop {$s['stop_id']} left alone: {$s['reason']}.");
        }
        foreach ($report['locations_kept'] as $l) {
            $this->warn("Location {$l['code']} ({$l['id']}) kept: {$l['reason']}.");
        }

        return self::SUCCESS;
    }

    /**
     * @return array{log_rows: int, stops_restored: int, stops_skipped: list<array{stop_id: string, reason: string}>, locations_deleted: int, locations_kept: list<array{id: string, code: string, reason: string}>}
     */
    public function rollback(?string $reason = null, bool $forced = false): array
    {
        return DB::transaction(function () use ($reason, $forced) {
            $lock = DB::getDriverName() === 'pgsql';
            $logs = DB::table('data_migration_log')->where('migration', self::MIGRATION)->whereNull('rolled_back_at')->orderBy('id')->get();
            $report = ['log_rows' => $logs->count(), 'stops_restored' => 0, 'stops_skipped' => [], 'locations_deleted' => 0, 'locations_kept' => []];
            if ($logs->isEmpty()) {
                return $report;
            }

            $expected = [];
            $candidates = [];
            foreach ($logs as $log) {
                $locationId = json_decode((string) $log->new_value, true)['location_id'] ?? null;
                $expected[$log->entity_id] = $locationId;
                if ($locationId !== null) {
                    $candidates[$locationId] = true;
                }
            }

            $current = [];
            foreach (array_chunk(array_keys($expected), $this->chunkSize) as $ids) {
                $query = DB::table('request_locations')->whereIn('id', $ids);
                foreach ($lock ? $query->lockForUpdate()->pluck('location_id', 'id') : $query->pluck('location_id', 'id') as $id => $locationId) {
                    $current[$id] = $locationId;
                }
            }

            foreach ($expected as $stopId => $locationId) {
                if (! array_key_exists($stopId, $current)) {
                    $report['stops_skipped'][] = ['stop_id' => $stopId, 'reason' => 'the stop no longer exists'];
                } elseif ($current[$stopId] === null) {
                    $report['stops_skipped'][] = ['stop_id' => $stopId, 'reason' => 'already unlinked'];
                } elseif ($current[$stopId] !== $locationId) {
                    $report['stops_skipped'][] = ['stop_id' => $stopId, 'reason' => 'moved to another location since the migration'];
                } elseif (DB::table('request_locations')->where('id', $stopId)->where('location_id', $locationId)->update(['location_id' => null]) === 1) {
                    $report['stops_restored']++;
                } else {
                    $report['stops_skipped'][] = ['stop_id' => $stopId, 'reason' => 'moved to another location concurrently'];
                }
            }

            $this->settleLocations(array_keys($candidates), $report, $lock);

            $stamp = now();
            foreach (array_chunk($logs->pluck('id')->all(), $this->chunkSize) as $ids) {
                DB::table('data_migration_log')->whereIn('id', $ids)->whereNull('rolled_back_at')->update(['rolled_back_at' => $stamp]);
            }

            AuditLog::create([
                'action' => 'migration.013.rollback',
                'entity_type' => 'data_migration_log',
                'after' => [
                    'log_rows' => $report['log_rows'],
                    'stops_restored' => $report['stops_restored'],
                    'stops_skipped' => count($report['stops_skipped']),
                    'locations_deleted' => $report['locations_deleted'],
                    'locations_kept' => count($report['locations_kept']),
                    'operator' => get_current_user() ?: (getenv('USERNAME') ?: getenv('USER') ?: 'unknown'),
                    'host' => gethostname() ?: 'unknown',
                    'forced' => $forced,
                    'reason' => $reason,
                    'db_user' => DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null,
                ],
            ]);

            return $report;
        });
    }

    /** Deletes the candidate locations that are unreferenced and unedited; lists the rest. */
    private function settleLocations(array $candidateIds, array &$report, bool $lock): void
    {
        $references = $this->referencingColumns();

        $locations = [];
        foreach (array_chunk($candidateIds, $this->chunkSize) as $ids) {
            $query = DB::table('locations')->whereIn('id', $ids)->where('source', 'migration')->whereNotNull('migration_key');
            foreach (($lock ? $query->lockForUpdate() : $query)->get() as $location) {
                $locations[] = $location;
            }
        }
        usort($locations, fn ($a, $b) => strcmp($a->code, $b->code));

        foreach ($locations as $location) {
            $reason = null;
            foreach ($references as [$table, $column]) {
                if (DB::table($table)->where($column, $location->id)->exists()) {
                    $reason = "still referenced by {$table}.{$column}";
                    break;
                }
            }
            if ($reason === null && ($location->updated_by !== null || $location->updated_at > $location->created_at)) {
                $reason = 'edited since the migration';
            }

            if ($reason === null) {
                try {
                    // One guarded statement inside a savepoint: a late reference keeps the location instead of aborting the run.
                    $deleted = DB::transaction(function () use ($location, $references) {
                        $query = DB::table('locations')->where('id', $location->id);
                        foreach ($references as [$table, $column]) {
                            $query->whereNotExists(fn (Builder $q) => $q->from($table)->selectRaw('1')->whereColumn("{$table}.{$column}", 'locations.id'));
                        }

                        return $query->delete();
                    });
                } catch (QueryException) {
                    $deleted = 0;
                }
                if ($deleted === 1) {
                    $report['locations_deleted']++;

                    continue;
                }
                $reason = 'referenced concurrently';
            }

            $report['locations_kept'][] = ['id' => $location->id, 'code' => $location->code, 'reason' => $reason];
        }
    }

    /** @return list<array{string, string}> every (table, column) holding a foreign key to locations */
    private function referencingColumns(): array
    {
        $pg = DB::getDriverName() === 'pgsql';
        $found = [];
        foreach (Schema::getTables() as $other) {
            if ($other['name'] === 'locations') {
                continue;
            }
            $qualified = $pg && ! empty($other['schema']) ? $other['schema'].'.'.$other['name'] : $other['name'];
            foreach (Schema::getForeignKeys($qualified) as $fk) {
                if ($fk['foreign_table'] === 'locations') {
                    foreach ($fk['columns'] as $column) {
                        $found[] = [$other['name'], $column];
                    }
                }
            }
        }

        return $found;
    }
}
