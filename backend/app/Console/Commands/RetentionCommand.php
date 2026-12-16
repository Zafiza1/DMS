<?php

namespace App\Console\Commands;

use App\Support\RetentionPolicy;
use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Shared plumbing of the retention jobs (T-085, PC-05, SECURITY-PLAN 6.4, DATABASE-SCHEMA 15 and 18.1).
 * A step deletes only past its horizon, only when the policy is set, and writes its counts to `audit_logs` in the
 * same transaction. On PostgreSQL the transaction sets `dms.retention_horizon` so the owner path of migration 021 opens.
 */
abstract class RetentionCommand extends Command
{
    protected function connection(): Connection
    {
        return DB::connection(RetentionPolicy::connection());
    }

    /** Run `$work` in one transaction with the retention horizon set (PostgreSQL); returns its counts. */
    protected function inRetentionTransaction(DateTimeImmutable $horizon, string $action, callable $work): array
    {
        $db = $this->connection();

        return $db->transaction(function () use ($db, $horizon, $action, $work) {
            if ($db->getDriverName() === 'pgsql') {
                $db->select("select set_config('dms.retention_horizon', ?, true)", [$horizon->format('Y-m-d H:i:s')]);
            }
            $counts = $work($db);
            $db->table('audit_logs')->insert([
                'id' => (string) Str::uuid(),
                'action' => $action,
                'entity_type' => 'retention',
                'after' => json_encode(['horizon' => $horizon->format('Y-m-d H:i:s').' UTC'] + $counts),
                'created_at' => now(),
            ]);

            return $counts;
        });
    }

    protected function noPolicy(string $key): int
    {
        $this->warn("No retention policy retention.{$key} in app_settings: nothing deleted.");

        return self::SUCCESS;
    }

    protected function retentionFailed(Throwable $e, string $what): int
    {
        $this->error("{$what} failed ({$e->getCode()}): retention deletes run as the table owner; see the retention runbook.");
        report($e);

        return self::FAILURE;
    }
}
