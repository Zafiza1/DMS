<?php

namespace App\Console\Commands;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * T-041: rollback procedure of data migration 013 (stops to locations; DATABASE-SCHEMA 13.1 and 13.4).
 *
 * 1. Every logged stop that still points at the location 013 gave it goes back to `location_id = NULL`.
 *    A stop that was re-pointed since, or deleted, is not touched (a destructive revert would corrupt later
 *    work) and is listed.
 * 2. Migrated locations (`source='migration'` with a `migration_key`) that nothing references any more and
 *    that were not edited are deleted. Referenced or edited ones are kept and listed.
 * 3. `rolled_back_at` is stamped on EVERY 013 log row, including skipped ones, otherwise migration 010
 *    cannot be rolled back (its down() refuses live log rows). Kept or skipped rows are reported here, not
 *    left open in the log.
 *
 * Idempotent: with no live log rows it reports "nothing to roll back". Run it before `migrate:rollback`.
 */
class Migration013Rollback extends Command
{
    /** Same value as the `NAME` constant of migration 013 (a test keeps them equal). */
    public const MIGRATION = '013_locations_from_request_stops';

    protected $signature = 'dms:migration-013-rollback {--force : Do not ask for confirmation}';

    protected $description = 'Undo data migration 013: restore stops to location_id NULL from data_migration_log, delete unreferenced migrated locations, keep and list referenced ones, stamp rolled_back_at on every log row.';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Roll back data migration 013 (stops to locations)?')) {
            $this->warn('Aborted, nothing changed.');

            return self::FAILURE;
        }

        $report = $this->rollback();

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
    public function rollback(): array
    {
        $name = self::MIGRATION;

        return DB::transaction(function () use ($name) {
            $logs = DB::table('data_migration_log')->where('migration', $name)->whereNull('rolled_back_at')->orderBy('id')->get();
            $report = ['log_rows' => $logs->count(), 'stops_restored' => 0, 'stops_skipped' => [], 'locations_deleted' => 0, 'locations_kept' => []];
            if ($logs->isEmpty()) {
                return $report;
            }

            $stopLocation = DB::table('request_locations')->whereIn('id', $logs->pluck('entity_id')->all())->pluck('location_id', 'id');
            foreach ($logs as $log) {
                $expected = json_decode((string) $log->new_value, true)['location_id'] ?? null;
                $current = $stopLocation[$log->entity_id] ?? false;
                if ($current === false) {
                    $report['stops_skipped'][] = ['stop_id' => $log->entity_id, 'reason' => 'the stop no longer exists'];
                } elseif ($current === null) {
                    $report['stops_skipped'][] = ['stop_id' => $log->entity_id, 'reason' => 'already unlinked'];
                } elseif ($current !== $expected) {
                    $report['stops_skipped'][] = ['stop_id' => $log->entity_id, 'reason' => 'moved to another location since the migration'];
                } else {
                    DB::table('request_locations')->where('id', $log->entity_id)->update(['location_id' => null]);
                    $report['stops_restored']++;
                }
            }

            $this->settleLocations($report);

            DB::table('data_migration_log')->where('migration', $name)->whereNull('rolled_back_at')->update(['rolled_back_at' => now()]);

            AuditLog::create([
                'action' => 'migration.013.rollback',
                'entity_type' => 'data_migration_log',
                'after' => [
                    'log_rows' => $report['log_rows'],
                    'stops_restored' => $report['stops_restored'],
                    'stops_skipped' => count($report['stops_skipped']),
                    'locations_deleted' => $report['locations_deleted'],
                    'locations_kept' => count($report['locations_kept']),
                ],
            ]);

            return $report;
        });
    }

    /** Deletes the migrated locations that are unreferenced and unedited; lists the rest. */
    private function settleLocations(array &$report): void
    {
        $references = $this->referencingColumns();

        foreach (DB::table('locations')->where('source', 'migration')->whereNotNull('migration_key')->orderBy('code')->get() as $location) {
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

            if ($reason !== null) {
                $report['locations_kept'][] = ['id' => $location->id, 'code' => $location->code, 'reason' => $reason];
            } else {
                DB::table('locations')->where('id', $location->id)->delete();
                $report['locations_deleted']++;
            }
        }
    }

    /** @return list<array{string, string}> every (table, column) holding a foreign key to locations */
    private function referencingColumns(): array
    {
        $found = [];
        foreach (Schema::getTables() as $other) {
            if ($other['name'] === 'locations') {
                continue;
            }
            foreach (Schema::getForeignKeys($other['name']) as $fk) {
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
