<?php

namespace App\Domain\Locations\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

/**
 * Locations (SECURITY-PLAN section 5.1): `location:view` reads, `location:manage` adds, edits and deactivates
 * (Super Admin, Supervisor). Admin Distribusi has no `location:manage`: it adds a location only from its own
 * editable request (`request:enter`). Nobody deletes: there is no delete ability and no route.
 */
class LocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('location:view');
    }

    public function view(User $user, Location $location): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('location:manage');
    }

    public function update(User $user, Location $location): bool
    {
        return $this->create($user);
    }

    /**
     * `POST /requests/{id}/locations`: the entering user, on their own request while it is editable
     * (`draft`, `revision` or `rejected`). The raw status is read because the `draft` state arrives with T-056.
     */
    public function createFromRequest(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $user->hasPermission('request:enter')
            && ($request->requester_user_id === $user->id
                || ($request->requester_user_id === null && $request->source === 'erp')) // any Admin completes an ERP draft (SP 5.1 `request:enter`)
            && in_array($request->getRawOriginal('status'), ['draft', 'revision', 'rejected'], true);
    }

    /** One-time migration tool: Super Admin only (SECURITY-PLAN 5.1, not every `location:manage` holder). */
    public function migrate(User $user): bool
    {
        return $this->create($user) && $user->hasRole(Role::SUPER_ADMIN);
    }
}
