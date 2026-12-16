<?php

namespace App\Domain\Field\Uploads\Policies;

use App\Domain\Field\Models\FieldUpload;
use App\Models\User;

/** `trip:evidence-view` (Super Admin, Manager, Supervisor; Dist Admin is refused until POD exists, SECURITY-PLAN 5.1). Checked on every request. */
class TripEvidencePolicy
{
    public function view(User $user, FieldUpload $upload): bool
    {
        return $this->viewAny($user);
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('trip:evidence-view');
    }
}
