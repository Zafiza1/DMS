<?php

namespace App\Domain\Integrations\Erp\Console;

use App\Domain\Integrations\Erp\Sync\ErpMasterSync;
use App\Domain\Integrations\Erp\Sync\ErpSyncSchedule;
use Illuminate\Console\Command;

/** Scheduled daily: does nothing without an active connection to the real ERP. */
class RunErpMasterSync extends Command
{
    protected $signature = 'dms:erp-master-sync';

    protected $description = 'Take warehouses, sites, customers and employees of the ERP into the master data';

    public function handle(ErpSyncSchedule $schedule, ErpMasterSync $sync): int
    {
        if (config('erp.driver') !== 'http' || ! $schedule->isConfigured()) {
            return self::SUCCESS;
        }
        $this->line($sync->run(null)['status'] ?? 'skipped: another one is running');

        return self::SUCCESS;
    }
}
