<?php

namespace App\Domain\Integrations\Erp\Console;

use App\Domain\Integrations\Erp\DeliveryStatus\DeliveryReporter;
use App\Domain\Integrations\Erp\Sync\ErpSyncSchedule;
use Illuminate\Console\Command;

/** Scheduled every minute: does nothing without an active connection to the real ERP, or when switched off. */
class ReportErpDeliveries extends Command
{
    protected $signature = 'dms:erp-delivery-updates';

    protected $description = 'Report new delivery steps of ERP sales orders to the ERP';

    public function handle(ErpSyncSchedule $schedule, DeliveryReporter $reporter): int
    {
        if (config('erp.delivery_updates') !== true || config('erp.driver') !== 'http' || ! $schedule->isConfigured()) {
            return self::SUCCESS;
        }
        $this->line($reporter->run().' sent');

        return self::SUCCESS;
    }
}
