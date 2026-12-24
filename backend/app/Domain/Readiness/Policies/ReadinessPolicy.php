<?php

namespace App\Domain\Readiness\Policies;

use App\Models\User;

/**
 * SECURITY-PLAN readiness permissions. Class-level checks (the models are only anchors for policy discovery).
 * `readiness:view` is not granted to driver/helper (T-049 Sec F9): their template read is a field route.
 * Super Admin holds `readiness:view` only, so it can neither edit nor confirm the template (S5 review M10).
 */
class ReadinessPolicy
{
    public function viewReadiness(User $user): bool
    {
        return $user->is_active && $user->hasPermission('readiness:view');
    }

    public function editTemplate(User $user): bool
    {
        return $user->is_active && $user->hasPermission('readiness:checklist-edit');
    }

    public function confirmTemplate(User $user): bool
    {
        return $user->is_active && $user->hasPermission('readiness:checklist-confirm');
    }

    public function recordOnBehalf(User $user): bool
    {
        return $user->is_active && $user->hasPermission('readiness:record-on-behalf');
    }

    public function recordLoadingCheck(User $user): bool
    {
        return $user->is_active && $user->hasPermission('plan:loading-check');
    }

    /** Stock and loaded quantities of a trip, and buying a shortage. */
    public function recordLoading(User $user): bool
    {
        return $user->is_active && $user->hasPermission('trip:loading');
    }
}
