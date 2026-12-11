<?php

namespace App\Domain\Fleet\Policies;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Models\User;

/**
 * Fleet master data — vehicles and crew (SECURITY-PLAN §5 "Fleet master data"):
 * Supervisor and Super Admin maintain it (`fleet:manage`); Manager and Admin Distribusi read it (`fleet:view`).
 * Records are never hard-deleted: vehicles are retired, crew deactivated.
 */
class FleetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('fleet:view');
    }

    public function view(User $user, Vehicle|CrewMember $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('fleet:manage');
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
