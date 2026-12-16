<?php

namespace App\Domain\Integrations\Erp\Sync;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** The "Sync now" job: runs the `queued` run created by the endpoint (API-SPEC 5.8). */
class ErpSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public int $timeout = 900;

    /** Queue of the ERP pull (ADR-0005): a worker runs `queue:work --queue=erp,default` (deploy/README.md, T-072 QA F2). */
    public const QUEUE = 'erp';

    public function __construct(public readonly string $runId, public readonly string $userId)
    {
        $this->onQueue(self::QUEUE);
    }

    public function handle(ErpSyncRunner $runner): void
    {
        if ($runner->runQueued($this->runId, $this->userId) === null) {
            $this->release(10); // lock held for a moment; the queued run stays reserved
        }
    }

    public function failed(?Throwable $e): void
    {
        app(ErpRunRegistry::class)->failQueued($this->runId);
    }
}
