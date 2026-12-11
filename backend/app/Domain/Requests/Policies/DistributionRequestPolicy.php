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
        return $user->is_active && $user->hasPermission('request:view');
    }

    /** No department scoping any more (SP §5.1): every `request:view` holder reads every request. */
    public function view(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && ($user->hasPermission('request:view') || $user->id === $request->requester_user_id);
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('request:enter');
    }

    public function update(User $user, DistributionRequest $request): bool
    {
        // Only the requester may edit, and only while revision is requested.
        return $user->is_active
            && $user->hasPermission('request:enter')
            && $user->id === $request->requester_user_id
            && $request->status === RequestStatus::Revision;
    }

    public function submit(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $user->hasPermission('request:enter')
            && $user->id === $request->requester_user_id
            && in_array($request->status, [RequestStatus::Revision, RequestStatus::Rejected], true);
    }

    /**
     * Transitional (Sprint 2 flow until T-056 removes department approval): a freshly submitted request is
     * released by a `request:validate` holder (Manager, Supervisor) who did not submit it. The retired
     * department-head and admin authority is not recreated for any role.
     */
    public function decide(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $user->hasPermission('request:validate')
            && $request->status === RequestStatus::Submitted
            && $user->id !== $request->requester_user_id;
    }

    /** Distribution validation & operational priority (FR-007, concept §5 stage 2). */
    public function validate(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $request->status === RequestStatus::InReview
            && $user->id !== $request->requester_user_id
            && $user->hasPermission('request:validate');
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
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission('request:cancel')) {
            return true;
        }

        // Entering user: own request only (SP: own draft; the draft state arrives with T-056).
        return $user->hasPermission('request:enter')
            && $user->id === $request->requester_user_id
            && ! $request->status->isTerminal();
    }
}
