<?php

namespace App\Domain\Identity\Admin\Policies;

use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;

/**
 * Four-eyes changes (SECURITY-PLAN 4.5, 5.1; APR-0011). Confirm and reject need `admin:role-confirm` (Super Admin or
 * Manager); the requester and the target are refused by RoleChangeService with their own codes. Cancel is the requester's.
 */
class RoleChangePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('admin:users-view');
    }

    public function view(User $user, RoleChangeRequest $change): bool
    {
        return $this->viewAny($user);
    }

    public function confirm(User $user, RoleChangeRequest $change): bool
    {
        return $user->is_active && $user->hasPermission('admin:role-confirm');
    }

    public function reject(User $user, RoleChangeRequest $change): bool
    {
        return $this->confirm($user, $change);
    }

    public function cancel(User $user, RoleChangeRequest $change): bool
    {
        return $user->is_active && $user->hasPermission('admin:roles') && $change->requested_by === $user->id;
    }
}
