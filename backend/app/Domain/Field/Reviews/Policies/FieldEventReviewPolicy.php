<?php

namespace App\Domain\Field\Reviews\Policies;

use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Identity\Models\Role;
use App\Models\User;

/** Office side of the field event reviews (SECURITY-PLAN 5.1 `trip:events`; deciding is the Supervisor's or Manager's, never Super Admin's). */
class FieldEventReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('trip:events');
    }

    public function decide(User $user, ?FieldEventReview $review = null): bool
    {
        return $this->viewAny($user) && $user->hasAnyRole([Role::SUPERVISOR, Role::MANAGER]);
    }
}
