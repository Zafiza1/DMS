<?php

namespace App\Domain\Field\Auth\Policies;

use App\Domain\Field\Models\FieldDevice;
use App\Models\User;

/** Revoking or re-enabling a field device needs `admin:field-devices` (Super Admin, Supervisor; SECURITY-PLAN 5.1). */
class FieldDevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('admin:field-devices');
    }

    public function revoke(User $user, FieldDevice $device): bool
    {
        return $user->is_active && $user->hasPermission('admin:field-devices');
    }

    public function reenable(User $user, FieldDevice $device): bool
    {
        return $this->revoke($user, $device);
    }
}
