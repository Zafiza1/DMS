<?php

namespace App\Domain\Identity\Admin\Console;

use App\Domain\Identity\Admin\Services\RoleChangeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Marks pending role changes older than 24 h as `expired` (T-045 review F5). Scheduled hourly. */
class ExpireRoleChanges extends Command
{
    protected $signature = 'dms:expire-role-changes';

    protected $description = 'Expire pending four-eyes role changes past their 24 h window';

    public function handle(RoleChangeService $changes): int
    {
        $count = DB::transaction(fn () => $changes->expireDue());
        $this->info("Expired {$count} role change(s).");

        return self::SUCCESS;
    }
}
