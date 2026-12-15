<?php

namespace App\Domain\Integrations\Erp\Policies;

use App\Models\User;

/** `erp:connection` (Super Admin): read, change and test the connection. Nobody else, not even to read. */
class ErpConnectionPolicy
{
    public function manage(User $user): bool
    {
        return $user->is_active && $user->hasPermission('erp:connection');
    }
}
