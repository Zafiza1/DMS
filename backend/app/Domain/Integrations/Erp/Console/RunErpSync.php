<?php

namespace App\Domain\Integrations\Erp\Console;

use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Domain\Integrations\Erp\Sync\ErpSyncRunner;
use App\Domain\Integrations\Erp\Sync\ErpSyncSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Scheduled ERP pull (ADR-0005 D3, T-072). Runs every minute from `routes/console.php`; it does work only when the
 * connection is active and the configured interval has passed since the last run. It refuses outright when the mock
 * driver would run in production without the explicit allowance (ADR-0005 D9, SECURITY-PLAN T-36, AL-11).
 */
class RunErpSync extends Command
{
    protected $signature = 'dms:erp-sync {--force : Run now even when the interval has not passed}';

    protected $description = 'Pull changed documents from the ERP when the connection is active and a run is due';

    public function handle(ErpSyncSchedule $schedule, ErpSyncRunner $runner): int
    {
        if (ErpMockGuard::violated()) {
            Log::critical('ERP sync refused: the mock driver is active in production', ['code' => 'ERP_MOCK_IN_PRODUCTION']);
            $this->error('ERP_MOCK_IN_PRODUCTION: the mock driver is not allowed in production.');

            return self::FAILURE;
        }
        if (! $schedule->isConfigured()) {
            return self::SUCCESS;
        }
        if (! $this->option('force') && ! $schedule->isDue()) {
            return self::SUCCESS;
        }

        $run = $runner->runScheduled();
        $this->line($run === null ? 'skipped: another run is active' : "run {$run->id}: {$run->status}");

        return self::SUCCESS;
    }
}
