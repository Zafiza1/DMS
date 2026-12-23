<?php

namespace App\Domain\MasterData\Policies;

use App\Domain\MasterData\Models\Customer;
use App\Models\User;

/** `customer:view` reads, `customer:manage` adds, edits and deactivates (SECURITY-PLAN section 5.1). Nobody deletes. */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('customer:view');
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('customer:manage');
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->create($user);
    }
}
