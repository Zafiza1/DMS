<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Models\User;

/** Controlled change (FR-017): Distribution Manager decides, never on their own request (APR-0005 D-04). */
class PlanChangeRequestPolicy
{
    public function view(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active && $user->hasPermission('plan:view');
    }

    public function decide(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active
            && $user->hasPermission('plan_change:approve')
            && $change->status === PlanChangeStatus::Pending
            && $user->id !== $change->requested_by;
    }

    public function cancel(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active
            && $user->hasPermission('plan_change:cancel')
            && $change->status === PlanChangeStatus::Pending
            && $user->id === $change->requested_by;
    }
}
