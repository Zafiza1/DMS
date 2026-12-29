<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** The "take all master data" button: too many rows for one web request. */
class ErpMasterSyncJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly string $userId)
    {
        $this->onQueue(ErpSyncJob::QUEUE);
    }

    public function handle(ErpMasterSync $sync): void
    {
        $sync->run(User::query()->find($this->userId));
    }

    public function failed(?Throwable $e): void
    {
        app(ErpMasterSync::class)->mark('failed');
    }
}
