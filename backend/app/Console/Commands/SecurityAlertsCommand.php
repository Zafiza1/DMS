<?php

namespace App\Console\Commands;

use App\Domain\Security\Alerts\AlertEngine;
use Illuminate\Console\Command;

/** T-084: evaluates the alert rules AL-01..AL-14 (scheduled every 5 minutes, routes/console.php). */
class SecurityAlertsCommand extends Command
{
    protected $signature = 'dms:security-alerts';

    protected $description = 'Evaluate the security alert rules (SECURITY-PLAN 8.3) and notify new findings';

    public function handle(AlertEngine $engine): int
    {
        $result = $engine->run();
        $this->info(sprintf('evaluated %d, stored %d, notified %d', $result['evaluated'], $result['stored'], $result['notified']));
        if ($result['failedRules'] !== []) {
            $this->error('failed rules: '.implode(', ', $result['failedRules']));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
