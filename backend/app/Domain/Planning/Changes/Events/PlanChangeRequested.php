<?php

namespace App\Domain\Planning\Changes\Events;

use App\Domain\Planning\Models\PlanChangeRequest;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A controlled change awaits the Distribution Manager's decision (notified by T-010). */
class PlanChangeRequested implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly PlanChangeRequest $change) {}
}
