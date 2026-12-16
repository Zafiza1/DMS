<?php

namespace App\Console\Commands;

use App\Support\RetentionPolicy;
use Throwable;

/**
 * `dms:retention-logs`: ERP sync logs past their horizon (DATABASE-SCHEMA 15, ADR-0005 D8): `erp_sync_run_items`
 * (`retention.erp_items_days`, proposal 90, append-only, owner only) and then `erp_sync_runs`
 * (`retention.erp_runs_days`, proposal 180, only runs without items left). `audit_logs` is never pruned.
 */
class RetentionLogsCommand extends RetentionCommand
{
    protected $signature = 'dms:retention-logs';

    protected $description = 'Delete ERP sync run items and runs past their retention horizon (owner role)';

    public function handle(): int
    {
        $status = self::SUCCESS;

        $items = RetentionPolicy::horizon('erp_items_days');
        if ($items === null) {
            $this->noPolicy('erp_items_days');
        } else {
            $status = $this->step($items, 'retention.erp_items_deleted', fn ($db) => $db->table('erp_sync_run_items')
                ->where('created_at', '<', $items->format('Y-m-d H:i:s'))->delete());
        }

        $runs = RetentionPolicy::horizon('erp_runs_days');
        if ($runs === null) {
            $this->noPolicy('erp_runs_days');
        } else {
            $status = max($status, $this->step($runs, 'retention.erp_runs_deleted', fn ($db) => $db->table('erp_sync_runs')
                ->where('started_at', '<', $runs->format('Y-m-d H:i:s'))
                ->whereNotNull('finished_at')
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('erp_sync_run_items')->whereColumn('erp_sync_run_items.run_id', 'erp_sync_runs.id'))
                ->delete()));
        }

        return $status;
    }

    private function step(\DateTimeImmutable $horizon, string $action, callable $delete): int
    {
        try {
            $counts = $this->inRetentionTransaction($horizon, $action, fn ($db) => ['rows' => $delete($db)]);
        } catch (Throwable $e) {
            return $this->retentionFailed($e, $action);
        }
        $this->info("{$action}: {$counts['rows']} rows.");

        return self::SUCCESS;
    }
}
