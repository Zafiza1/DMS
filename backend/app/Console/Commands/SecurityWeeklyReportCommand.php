<?php

namespace App\Console\Commands;

use App\Domain\Security\Alerts\WeeklyAccessReport;
use Illuminate\Console\Command;

/** T-084: weekly access report to the Manager (scheduled Monday 07:00, routes/console.php). */
class SecurityWeeklyReportCommand extends Command
{
    protected $signature = 'dms:security-weekly-report';

    protected $description = 'Send the weekly access report (privileged changes, PII reveals, discards, assist, role anomalies) to the Manager';

    public function handle(WeeklyAccessReport $report): int
    {
        $result = $report->send();
        $this->info("sent to {$result['notified']} manager(s)");

        return self::SUCCESS;
    }
}
