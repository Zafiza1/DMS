<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Models\User;

/**
 * SECURITY-PLAN §5 "Build/submit DP" and "Approve DP"; APR-0005 D-01 (only drafts are
 * edited) and D-04 (Distribution Manager approves; approver is never the builder or submitter).
 */
class DistributionPlanPolicy
{
    private const VIEWERS = [Role::PLANNER, Role::MANAGER, Role::ADMIN, Role::AUDITOR, Role::FLEET_COORDINATOR, Role::WAREHOUSE];

    private const BUILDERS = [Role::PLANNER, Role::MANAGER];

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(self::VIEWERS);
    }

    public function view(User $user, DistributionPlan $plan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(self::BUILDERS);
    }

    public function update(User $user, DistributionPlan $plan): bool
    {
        return $this->create($user) && $plan->status === PlanStatus::Draft;
    }

    public function validate(User $user, DistributionPlan $plan): bool
    {
        return $this->create($user) && in_array($plan->status, [PlanStatus::Draft, PlanStatus::PendingApproval], true);
    }

    public function submit(User $user, DistributionPlan $plan): bool
    {
        return $this->update($user, $plan);
    }

    public function approve(User $user, DistributionPlan $plan): bool
    {
        return $user->is_active
            && $user->hasRole(Role::MANAGER)
            && $plan->status === PlanStatus::PendingApproval
            && $plan->submitted_by !== null // fail closed: an unrecorded submitter cannot be checked for SoD
            && $user->id !== $plan->created_by
            && $user->id !== $plan->submitted_by;
    }

    /** Returning a submitted plan to draft follows the same authority as approving it. */
    public function reject(User $user, DistributionPlan $plan): bool
    {
        return $this->approve($user, $plan);
    }

    /** Drafts and pending plans: builders. Active plans carry dispatched work: manager only. */
    public function cancel(User $user, DistributionPlan $plan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return match ($plan->status) {
            PlanStatus::Draft, PlanStatus::PendingApproval => $user->hasAnyRole(self::BUILDERS),
            PlanStatus::Active => $user->hasRole(Role::MANAGER),
            default => false,
        };
    }

    /** Active plans change only through a controlled change request (FR-017). */
    public function requestChange(User $user, DistributionPlan $plan): bool
    {
        return $this->create($user) && $plan->status === PlanStatus::Active;
    }
}
