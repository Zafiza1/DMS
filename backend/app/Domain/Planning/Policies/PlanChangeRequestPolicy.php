<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Shared\Services\AppSettings;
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
            && (! $user->needsPlanApproval() || ($user->id !== $change->requested_by && ! $this->strictlyExcluded($user, $change)));
    }

    /** Q-S7-6 (SEC-08), default off: the decider is also not the plan's creator or submitter. */
    private function strictlyExcluded(User $user, PlanChangeRequest $change): bool
    {
        return AppSettings::bool('strict_plan_change_sod')
            && DistributionPlan::query()->whereKey($change->plan_id)
                ->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('submitted_by', $user->id))->exists();
    }

    public function cancel(User $user, PlanChangeRequest $change): bool
    {
        return $user->is_active
            && $user->hasPermission('plan_change:cancel')
            && $change->status === PlanChangeStatus::Pending
            && $user->id === $change->requested_by;
    }
}
