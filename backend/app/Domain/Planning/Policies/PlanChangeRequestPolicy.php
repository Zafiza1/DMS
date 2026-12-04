<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Models\User;

/** Controlled change (FR-017): Distribution Manager decides, never on their own request (APR-0005 D-04). */
class PlanChangeRequestPolicy
{
    public function view(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active && $user->hasAnyRole([Role::PLANNER, Role::MANAGER, Role::ADMIN, Role::AUDITOR, Role::FLEET_COORDINATOR, Role::WAREHOUSE]);
    }

    public function decide(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active
            && $user->hasRole(Role::MANAGER)
            && $change->status === PlanChangeStatus::Pending
            && $user->id !== $change->requested_by;
    }

    public function cancel(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active
            && $change->status === PlanChangeStatus::Pending
            && $user->id === $change->requested_by;
    }
}
