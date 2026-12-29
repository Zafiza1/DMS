<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Models\User;

/**
 * SECURITY-PLAN §5 "Build/submit DP" and "Approve DP"; APR-0005 D-01 (only drafts are
 * edited) and D-04 (Distribution Manager approves; approver is never the builder or submitter).
 */
class DistributionPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('plan:view');
    }

    public function view(User $user, DistributionPlan $plan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('plan:build');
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
            && $user->hasPermission('plan:approve')
            && $plan->status === PlanStatus::PendingApproval
            && $plan->submitted_by !== null // fail closed: an unrecorded submitter cannot be checked for SoD
            && (! $user->needsPlanApproval() || ($user->id !== $plan->created_by && $user->id !== $plan->submitted_by));
    }

    /** Returning a submitted plan to draft follows the same authority as approving it. */
    public function reject(User $user, DistributionPlan $plan): bool
    {
        return $this->approve($user, $plan);
    }

    /** Drafts and pending plans: `plan:build`. Active plans carry dispatched work: `plan:approve` (Manager) only. */
    public function cancel(User $user, DistributionPlan $plan): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return match ($plan->status) {
            PlanStatus::Draft, PlanStatus::PendingApproval => $user->hasPermission('plan:build'),
            PlanStatus::Active => $user->hasPermission('plan:approve'),
            default => false,
        };
    }

    /** Loading documents may still arrive while an approved plan is being loaded. */
    public function attachLoading(User $user, DistributionPlan $plan): bool
    {
        return $user->is_active
            && ($user->hasPermission('plan:build') || $user->hasPermission('plan:loading-check'))
            && in_array($plan->status, [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active], true);
    }

    /** Crew allowance and fuel price behind the cost estimate. */
    public function manageCosts(User $user): bool
    {
        return $user->is_active && $user->hasPermission('trip_costs:manage');
    }

    /** Active plans change only through a controlled change request (FR-017). */
    public function requestChange(User $user, DistributionPlan $plan): bool
    {
        return $this->create($user) && $plan->status === PlanStatus::Active;
    }
}
