<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\Security\ErpConnectionSettings;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use Carbon\CarbonImmutable;

/**
 * What the connection settings mean for the sync: is it configured, how often, when is the next scheduled run.
 * "Configured" is an active `erp_connections` row for the configured system (runs reference it by foreign key), also
 * with the mock driver: the Super Admin activates the connection before any run, scheduled or manual.
 */
class ErpSyncSchedule
{
    public function __construct(private readonly ErpConnectionSettings $settings) {}

    public function system(): string
    {
        return (string) config('erp.system');
    }

    public function connection(): ?ErpConnection
    {
        return $this->settings->current();
    }

    public function isConfigured(): bool
    {
        return $this->connection()?->is_active === true;
    }

    public function intervalMinutes(): int
    {
        return (int) ($this->connection()?->interval_minutes ?? 15);
    }

    /** `null` when the connection is not active; otherwise the time the scheduler will start the next run (now when overdue). */
    public function nextRunAt(): ?CarbonImmutable
    {
        if (! $this->isConfigured()) {
            return null;
        }
        $last = ErpSyncRun::query()->where('system', $this->system())->whereNotNull('queued_at')->orderByDesc('queued_at')->value('queued_at');
        $now = CarbonImmutable::now();
        if ($last === null) {
            return $now;
        }
        $next = CarbonImmutable::instance($last)->addMinutes($this->intervalMinutes());

        return $next->lessThan($now) ? $now : $next;
    }

    public function isDue(): bool
    {
        $next = $this->nextRunAt();

        return $next !== null && ! $next->greaterThan(CarbonImmutable::now());
    }
}
