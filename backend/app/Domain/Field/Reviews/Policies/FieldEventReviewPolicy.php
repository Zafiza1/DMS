<?php

namespace App\Domain\Field\Reviews\Policies;

use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Identity\Models\Role;
use App\Models\User;

/** Office side of the field event reviews (SECURITY-PLAN 5.1 `trip:events`; APR-0018: whoever holds it may read and decide). */
class FieldEventReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('trip:events');
    }

    public function decide(User $user, ?FieldEventReview $review = null): bool
    {
        return $this->viewAny($user); // APR-0018: `trip:events` decides, not the role
    }
}
