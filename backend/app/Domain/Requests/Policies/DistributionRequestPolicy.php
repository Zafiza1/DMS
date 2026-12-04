<?php

namespace App\Domain\Requests\Policies;

use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

class DistributionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole([
            Role::REQUESTER, Role::APPROVER, Role::PLANNER, Role::WAREHOUSE,
            Role::ADMIN, Role::MANAGER, Role::AUDITOR,
        ]);
    }

    public function view(User $user, DistributionRequest $request): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasAnyRole([Role::ADMIN, Role::MANAGER, Role::AUDITOR, Role::PLANNER])) {
            return true;
        }

        if ($user->id === $request->requester_user_id) {
            return true;
        }

        // Approvers may view requests of their own department.
        return $user->hasRole(Role::APPROVER) && $user->department_id === $request->department_id;
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasAnyRole([
            Role::REQUESTER, Role::APPROVER, Role::PLANNER, Role::ADMIN, Role::MANAGER,
        ]);
    }

    public function update(User $user, DistributionRequest $request): bool
    {
        // Only the requester may edit, and only while revision is requested.
        return $user->id === $request->requester_user_id
            && $request->status === RequestStatus::Revision;
    }

    public function submit(User $user, DistributionRequest $request): bool
    {
        return $user->id === $request->requester_user_id
            && in_array($request->status, [RequestStatus::Revision, RequestStatus::Rejected], true);
    }

    public function decide(User $user, DistributionRequest $request): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        if (! in_array($request->status, [RequestStatus::Submitted, RequestStatus::InReview], true)) {
            return false;
        }

        // Dept head approves requests of their own department; cannot approve own request.
        return $user->hasRole(Role::APPROVER)
            && $user->department_id === $request->department_id
            && $user->id !== $request->requester_user_id;
    }

    public function emergencyApprove(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $user->hasAnyRole([Role::MANAGER, Role::ADMIN])
            && $request->is_emergency;
    }

    public function cancel(User $user, DistributionRequest $request): bool
    {
        if ($user->hasAnyRole([Role::ADMIN, Role::MANAGER, Role::PLANNER])) {
            return true;
        }

        return $user->id === $request->requester_user_id
            && ! $request->status->isTerminal();
    }
}
