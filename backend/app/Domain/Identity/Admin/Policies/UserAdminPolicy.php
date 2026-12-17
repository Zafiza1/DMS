<?php

namespace App\Domain\Identity\Admin\Policies;

use App\Models\User;

/**
 * Users and roles (SECURITY-PLAN 5.1): `admin:users-view` reads (Super Admin, Manager; APR-0011 closes the T-049
 * `v ‡` question), `admin:users` writes users, `admin:roles` requests role changes. Both write codes are Super Admin
 * only. The per-record rules (own user, SOD_OWN_ROLE; four-eyes) live in the services, which re-check them under lock.
 *
 * Ownership (SEC-T053-09): this policy is registered for `User::class` for the whole application, so it OWNS every
 * `Gate` check on a `User` model. Another feature that authorises on a `User` must use a distinct ability name
 * (the abilities here are `viewAny`, `view`, `create`, `update`, `changeRoles`, `changePermissions`) or its own policy class, never reuse these.
 */
class UserAdminPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->holds($user, 'admin:users-view');
    }

    public function view(User $user, User $target): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->holds($user, 'admin:users');
    }

    public function update(User $user, User $target): bool
    {
        return $this->create($user);
    }

    public function changeRoles(User $user, User $target): bool
    {
        return $this->holds($user, 'admin:roles');
    }

    /** APR-0018: per-user permission list; same holders as a role change request. */
    public function changePermissions(User $user, User $target): bool
    {
        return $this->holds($user, 'admin:roles');
    }

    private function holds(User $user, string $permission): bool
    {
        return $user->is_active && $user->hasPermission($permission);
    }
}
