<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Integrations\Erp\Exceptions\ErpSyncInProgress;
use App\Domain\Integrations\Models\ErpSyncRun;
use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Entry point for a scheduled or a manual run (ADR-0005 D3). A cache lock keeps the two from starting together; the
 * run registry (cursor row lock, `uq_erp_run_active`, the owner fence) is the guarantee behind it, so a lost lock
 * (cache flushed, a second cache store) still cannot produce two live runs. Each method returns `null` when it did
 * not run: lock held or another run active.
 */
class ErpSyncRunner
{
    public function __construct(private readonly ErpSyncService $service, private readonly ErpSyncSchedule $schedule) {}

    public function runScheduled(): ?ErpSyncRun
    {
        return $this->locked(fn () => $this->service->run($this->schedule->system(), 'schedule'));
    }

    public function runQueued(string $runId, string $userId): ?ErpSyncRun
    {
        return $this->locked(fn () => $this->service->run($this->schedule->system(), 'manual', $userId, $runId));
    }

    /** @param  Closure(): ErpSyncRun  $work */
    private function locked(Closure $work): ?ErpSyncRun
    {
        $lock = Cache::lock('erp-sync:'.$this->schedule->system(), (int) config('erp.stale_run_seconds', 900) + 60);
        if (! $lock->get()) {
            return null;
        }

        try {
            return $work();
        } catch (ErpSyncInProgress) {
            return null;
        } finally {
            $lock->release();
        }
    }
}
