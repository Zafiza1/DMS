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
        // Dept approval happens only on a freshly submitted request, and nobody —
        // admin included — may approve a request they submitted (APR-0004).
        if (! $user->is_active
            || $request->status !== RequestStatus::Submitted
            || $user->id === $request->requester_user_id) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        // Dept head approves requests of their own department.
        return $user->hasRole(Role::APPROVER)
            && $user->department_id === $request->department_id;
    }

    /** Distribution validation & operational priority (FR-007, concept §5 stage 2). */
    public function validate(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $request->status === RequestStatus::InReview
            && $user->id !== $request->requester_user_id
            && $user->hasAnyRole([Role::PLANNER, Role::MANAGER, Role::ADMIN]);
    }

    /** Expedited path: Distribution Manager only (APR-0004). */
    public function emergencyApprove(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $request->is_emergency
            && $user->hasRole(Role::MANAGER)
            && $user->id !== $request->requester_user_id
            && in_array($request->status, [RequestStatus::Submitted, RequestStatus::InReview], true);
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
