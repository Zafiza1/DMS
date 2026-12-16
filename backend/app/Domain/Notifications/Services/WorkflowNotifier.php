<?php

namespace App\Domain\Notifications\Services;

use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;

/**
 * Who hears about request, plan and plan-change workflow events (T-010, S1/S2 events). Recipients (open question:
 * confirm with the business): request submitted -> Supervisors; validated / rejected / returned -> everyone who
 * entered, completed, submitted or requested it; plan submitted -> Managers; plan approved / rejected -> the plan's
 * creator and submitter; change requested -> Managers; change decided -> the requester. The actor never hears about
 * their own action. Call inside the transaction of the change: rows roll back with it.
 */
class WorkflowNotifier
{
    public function __construct(private readonly Notifier $notifier) {}

    public function requestMoved(DistributionRequest $request, RequestStatus $from, RequestStatus $to, User $actor): void
    {
        $data = ['entity_type' => 'request', 'entity_id' => $request->id, 'code' => $request->code];
        if ($to === RequestStatus::InReview) {
            $this->notifier->toRoles('request.submitted', $data, [Role::SUPERVISOR], $actor->id);

            return;
        }
        $event = match (true) {
            $from === RequestStatus::InReview && $to === RequestStatus::Validated => 'request.validated',
            $from === RequestStatus::InReview && $to === RequestStatus::Rejected => 'request.rejected',
            $from === RequestStatus::InReview && $to === RequestStatus::Revision => 'request.revision',
            default => null,
        };
        if ($event !== null) {
            $this->notifier->toUsers($event, $data, [$request->entered_by, $request->completed_by, $request->submitted_by, $request->requester_user_id], $actor->id);
        }
    }

    public function planSubmitted(DistributionPlan $plan, User $actor): void
    {
        $this->notifier->toRoles('plan.submitted', $this->plan($plan), [Role::MANAGER], $actor->id);
    }

    public function planDecided(string $event, DistributionPlan $plan, ?string $submittedBy, User $actor): void
    {
        $this->notifier->toUsers($event, $this->plan($plan), [$plan->created_by, $submittedBy ?? $plan->submitted_by], $actor->id);
    }

    public function changeRequested(PlanChangeRequest $change): void
    {
        $this->notifier->toRoles('plan_change.requested', $this->change($change), [Role::MANAGER], $change->requested_by);
    }

    public function changeDecided(PlanChangeRequest $change): void
    {
        $event = match ($change->status->value) {
            'approved' => 'plan_change.approved',
            'rejected' => 'plan_change.rejected',
            'cancelled' => 'plan_change.cancelled',
            default => null,
        };
        if ($event !== null) {
            $this->notifier->toUsers($event, $this->change($change), [$change->requested_by], $change->decided_by);
        }
    }

    /** @return array<string, mixed> */
    private function plan(DistributionPlan $plan): array
    {
        return ['entity_type' => 'plan', 'entity_id' => $plan->id, 'code' => $plan->code];
    }

    /** @return array<string, mixed> */
    private function change(PlanChangeRequest $change): array
    {
        $change->loadMissing('plan:id,code');

        return ['entity_type' => 'plan_change', 'entity_id' => $change->id, 'plan_id' => $change->plan_id, 'code' => $change->plan?->code];
    }
}
