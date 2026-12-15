<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\Trip;
use App\Models\User;

/**
 * SECURITY-PLAN `trip:assign` and `trip:cancel`; R-2 (APR-0009): a Supervisor cancels trips of draft or
 * pending plans, a trip of an `active` plan is Manager only (`plan:approve`). Started trips and plans that
 * are over are state conflicts (409 from TripService), not authorisation failures.
 */
class TripPolicy
{
    /** Trips are assigned while the plan is still a draft; an approved plan changes through a controlled change (FR-017). */
    public function assign(User $user, Trip $trip): bool
    {
        return $user->is_active && $user->hasPermission('trip:assign');
    }

    public function cancel(User $user, Trip $trip): bool
    {
        if (! $user->is_active || ! $user->hasPermission('trip:cancel')) {
            return false;
        }

        return $trip->plan?->status !== PlanStatus::Active || $user->hasPermission('plan:approve');
    }
}
