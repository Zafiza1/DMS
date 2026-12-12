<?php

namespace App\Domain\Planning\Policies;

use App\Domain\Planning\Models\CargoCompatibilityRule;
use App\Models\User;

/**
 * Safety rules (FR-013, APR-0005 D-05): readable by distribution roles, editable by the
 * Distribution Manager only. The pair matrix is fixed by migrations, so rows are never
 * created or deleted through the application (fail-closed design).
 */
class CargoCompatibilityRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('cargo_rules:view');
    }

    public function update(User $user, CargoCompatibilityRule $rule): bool
    {
        return $user->is_active && $user->hasPermission('cargo_rules:manage');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, CargoCompatibilityRule $rule): bool
    {
        return false;
    }
}
