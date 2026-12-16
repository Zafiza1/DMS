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

    /** Creating a downtime block by hand (`fleet:downtime-create`, Supervisor only; SOD-09). */
    public function createDowntime(User $user, Vehicle $vehicle): bool
    {
        return $user->is_active && $user->hasPermission('fleet:downtime-create');
    }

    /** Clearing a downtime block (`fleet:clear-downtime`, Supervisor only; SOD-09). */
    public function clearDowntime(User $user, Vehicle $vehicle): bool
    {
        return $user->is_active && $user->hasPermission('fleet:clear-downtime');
    }

    /** Phone, masked KTP/SIM number, leave reason (`fleet:pii-view`, SECURITY-PLAN 6.2; Sec F9 of the T-049 review). */
    public function viewPii(User $user, ?CrewMember $crew = null): bool
    {
        return $user->is_active && $user->hasPermission('fleet:pii-view');
    }

    /** The audited unmask of one KTP/SIM number (PC-03). */
    public function revealPii(User $user, CrewMember $crew): bool
    {
        return $this->viewPii($user, $crew);
    }

    public function delete(User $user, Vehicle|CrewMember $record): bool
    {
        return false;
    }
}
