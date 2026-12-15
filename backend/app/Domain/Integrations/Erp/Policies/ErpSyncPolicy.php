<?php

namespace App\Domain\Integrations\Erp\Policies;

use App\Models\User;

/** ERP sync permissions (SECURITY-PLAN 5.1): `erp:sync`, `erp:log-view`, `erp:quarantine-retry`. */
class ErpSyncPolicy
{
    public function sync(User $user): bool
    {
        return $user->is_active && $user->hasPermission('erp:sync');
    }

    public function view(User $user): bool
    {
        return $user->is_active && $user->hasPermission('erp:log-view');
    }

    public function retry(User $user): bool
    {
        return $user->is_active && $user->hasPermission('erp:quarantine-retry');
    }
}
