<?php

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\Employee;
use App\Models\User;

/** `employee:view` reads, `employee:manage` adds, edits and deactivates (SECURITY-PLAN section 5.1). Nobody deletes. */
class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('employee:view');
    }

    public function view(User $user, Employee $employee): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('employee:manage');
    }

    public function update(User $user, Employee $employee): bool
    {
        return $this->create($user);
    }
}
