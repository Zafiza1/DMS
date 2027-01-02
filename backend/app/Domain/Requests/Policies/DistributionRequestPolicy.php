<?php

namespace App\Domain\Requests\Policies;

use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

/**
 * Who may act on a request (SP §5.1). The state of the request is NOT checked by the endpoint gates: a wrong state is a 409
 * `REQUEST_STATE_INVALID` raised by the services, not a 403. Separation of duties on validate (SOD-01/02) lives in
 * `RequestService` because it answers its own codes (`SOD_OWN_ENTRY`, `SOD_OWN_COMPLETION`).
 */
class DistributionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission('request:view');
    }

    /** No department scoping any more (SP §5.1): every `request:view` holder reads every request. */
    public function view(User $user, DistributionRequest $request): bool
    {
        return $user->is_active && $user->hasPermission('request:view');
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->hasPermission('request:enter');
    }

    /** Edit, submit and attach: the Admin who entered a manual request, or any Admin for an ERP draft (FR-006b). */
    public function update(User $user, DistributionRequest $request): bool
    {
        return $user->is_active
            && $user->hasPermission('request:enter')
            && ($request->source === 'erp' || ($request->entered_by !== null && $request->entered_by === $user->id));
    }

    public function submit(User $user, DistributionRequest $request): bool
    {
        return $this->update($user, $request);
    }

    /**
     * May this user validate, return or reject this request right now (SOD-01, SOD-02, NULL-safe)? Used by `can()`
     * checks and the UI. The endpoint gates on `decide` and lets `RequestService` answer the specific refusal.
     */
    public function validate(User $user, DistributionRequest $request): bool
    {
        if (! $this->decide($user, $request) || $request->status !== RequestStatus::InReview) {
            return false;
        }
        foreach ([$request->entered_by, $request->completed_by, $request->submitted_by] as $participant) {
            if ($participant !== null && $participant === $user->id) {
                return false;
            }
        }

        return true;
    }

    /** Endpoint gate for validate, return and reject (FR-007): the permission only; state and duties are the service's answers. */
    public function decide(User $user, DistributionRequest $request): bool
    {
        return $user->is_active && $user->hasPermission('request:validate');
    }

    /** `request:cancel` holders cancel any request in a cancellable state; Admin cancels only their own draft. */
    public function cancel(User $user, DistributionRequest $request): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($user->hasPermission('request:cancel')) {
            return true;
        }

        return $user->hasPermission('request:enter')
            && $request->status === RequestStatus::Draft
            && $request->entered_by !== null
            && $request->entered_by === $user->id;
    }

    /** Confirm the delivered quantities and close: whoever validates requests. The state is the service's answer. */
    public function close(User $user, DistributionRequest $request): bool
    {
        return $user->is_active && $user->hasPermission('request:validate');
    }

    /** Manual-intake control view (FR-003a): `request:control-view` (Manager, Super Admin). */
    public function viewControl(User $user): bool
    {
        return $user->is_active && $user->hasPermission('request:control-view');
    }

    public function viewWarnings(User $user, DistributionRequest $request): bool
    {
        return $user->is_active && $user->hasPermission('request:warnings');
    }

    public function dismissWarning(User $user, DistributionRequest $request): bool
    {
        return $user->is_active && $user->hasPermission('request:warnings-dismiss');
    }
}
