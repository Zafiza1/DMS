<?php

namespace App\Domain\Fleet\Policies;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Models\User;

/**
 * Fleet master data — vehicles and crew (SECURITY-PLAN §5 "Fleet master data"):
 * fleet coordinator and admin maintain it; planning roles and auditors read it.
 * Records are never hard-deleted: vehicles are retired, crew deactivated.
 */
class FleetPolicy
{
    private const READERS = [Role::FLEET_COORDINATOR, Role::ADMIN, Role::PLANNER, Role::MANAGER, Role::AUDITOR];

    private const MAINTAINERS = [Role::FLEET_COORDINATOR, Role::ADMIN];

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(self::READERS);
    }

    public function view(User $user, Vehicle|CrewMember $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole(self::MAINTAINERS);
    }

    public function update(User $user, Vehicle|CrewMember $record): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Vehicle|CrewMember $record): bool
    {
        return false;
    }
}
