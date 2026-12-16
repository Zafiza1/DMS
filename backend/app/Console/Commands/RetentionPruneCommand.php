<?php

namespace App\Console\Commands;

/**
 * `dms:retention-prune`: the nightly entry point (ARCHITECTURE "nightly prune"). Runs the three retention commands;
 * each one deletes nothing without its `retention.*` policy value in app_settings. Exit code is non-zero if any failed.
 * The scheduler host needs the owner credentials (PG_OWNER_USERNAME / PG_OWNER_PASSWORD) for the append-only steps.
 */
class RetentionPruneCommand extends RetentionCommand
{
    protected $signature = 'dms:retention-prune';

    protected $description = 'Nightly retention: uploads, ERP logs, crew PII (each needs its policy in app_settings)';

    public function handle(): int
    {
        $status = self::SUCCESS;
        foreach (['dms:retention-uploads', 'dms:retention-logs', 'dms:retention-crew-pii'] as $command) {
            $status = max($status, $this->call($command));
        }

        return $status;
    }
}
