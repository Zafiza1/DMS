<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Notifications\Services\WorkflowNotifier;
use App\Domain\Planning\Audit\PlanEditorTrail;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Readiness\Services\TripLoadingService;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Services\RequestService;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Plan lifecycle (T-027; FR-011, FR-012, FR-017, FR-018; APR-0005 D-01/D-02/D-04; APR-0006).
 *
 * draft --submit--> pending_approval --approve--> active
 *   ^                    |  reject                  |
 *   +--------------------+                          cancel (manager) --> cancelled
 * draft/pending --cancel (builder)--> cancelled
 *
 * Every transition locks the plan row and re-checks its state (409 when it moved on). Submit and
 * approve also lock the plan's requests (and, for approve, its vehicles and crew) and re-run the
 * constraint engine inside the transaction: any error blocks; warnings must be acknowledged on submit.
 * Approval makes the requests `planned`, the trips `planned` and stores version 1 as an immutable
 * snapshot including the violations seen at that moment. Actors come from the session, never input.
 */
class PlanLifecycle
{
    public function __construct(
        private readonly PlanConstraintChecker $checker,
        private readonly RequestService $requests,
        private readonly PlanSnapshot $snapshots,
        private readonly WorkflowNotifier $notifier,
        private readonly TripLoadingService $loading,
        private readonly WorkOrderService $workOrders,
    ) {}

    /**
     * @param  string|null  $expectedUpdatedAt  the plan's updatedAt as the submitter last saw it; a submit of a
     *                                          draft someone else changed meanwhile is refused (409)
     */
    public function submit(DistributionPlan $plan, User $actor, bool $acknowledgeWarnings, ?string $expectedUpdatedAt = null): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $actor, $acknowledgeWarnings, $expectedUpdatedAt) {
            $locked = $this->lockIn($plan, [PlanStatus::Draft]);
            if ($expectedUpdatedAt !== null && ! $locked->updated_at->equalTo(Carbon::parse($expectedUpdatedAt))) {
                throw ApiProblem::of('CONFLICT');
            }
            $this->lockAndRecheckRequests($locked);

            $violations = $this->checker->check($locked);
            $this->blockOnErrors($locked, $violations, 'submitted');

            $warnings = $violations->reject->isError();
            if ($warnings->isNotEmpty() && ! $acknowledgeWarnings) {
                $this->refuse(Language::pick("Rencana {$locked->code} punya {$warnings->count()} peringatan; setujui peringatannya untuk mengajukan.", "Plan {$locked->code} has {$warnings->count()} warning(s); acknowledge them to submit."), $violations);
            }

            $locked->update(['status' => PlanStatus::PendingApproval, 'submitted_by' => $actor->id, 'submitted_at' => now()]);
            AuditLogger::record('plan.submitted', $locked, ['status' => PlanStatus::Draft->value], [
                'status' => PlanStatus::PendingApproval->value,
                'acknowledged_warnings' => $warnings->pluck('code')->values()->all(),
            ]);

            // A Super Admin waits for nobody. A refusal of the approval undoes the submit, so the plan stays a draft.
            if (! $actor->needsPlanApproval()) {
                return $this->approve($locked, $actor, null, $locked->refresh()->updated_at->toISOString());
            }
            $this->notifier->planSubmitted($locked, $actor);

            return $locked;
        });
    }

    /**
     * @param  string  $expectedUpdatedAt  the plan's updatedAt as reviewed — approval of a version the manager did not see is refused
     */
    public function approve(DistributionPlan $plan, User $actor, ?string $note, string $expectedUpdatedAt): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $actor, $note, $expectedUpdatedAt) {
            $locked = $this->lockIn($plan, [PlanStatus::PendingApproval]);
            if (! $locked->updated_at->equalTo(Carbon::parse($expectedUpdatedAt))) {
                throw ApiProblem::of('CONFLICT');
            }
            $this->assertIndependentApprover($locked, $actor);
            $requests = $this->lockAndRecheckRequests($locked);
            $this->lockResources($locked);

            $violations = $this->checker->check($locked);
            $this->blockOnErrors($locked, $violations, 'approved');
            $this->loading->assertNoKnownShortage($locked);

            $locked->update(['status' => PlanStatus::Active, 'approved_by' => $actor->id, 'approved_at' => now()]);
            $this->activeTrips($locked)->each(function (Trip $trip): void {
                $trip->update(['status' => TripStatus::Assigned, 'driver_id' => TripLogins::driverOf($trip)]);
                $this->workOrders->issue($trip);
            });

            foreach ($requests as $request) {
                $this->requests->transition($request, RequestStatus::Planned, $actor, "Planned in {$locked->code}");
            }

            $this->snapshots->record($locked, $actor, $violations);

            AuditLogger::record('plan.approved', $locked, ['status' => PlanStatus::PendingApproval->value], [
                'status' => PlanStatus::Active->value,
                'version' => $locked->version,
                'note' => $note,
                'warnings' => $violations->pluck('code')->values()->all(),
            ]);
            $this->notifier->planDecided('plan.approved', $locked, null, $actor);

            return $locked;
        });
    }

    public function reject(DistributionPlan $plan, User $actor, string $note): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $actor, $note) {
            $locked = $this->lockIn($plan, [PlanStatus::PendingApproval]);
            $submitter = $locked->submitted_by;
            $locked->update(['status' => PlanStatus::Draft, 'submitted_by' => null, 'submitted_at' => null]);
            AuditLogger::record('plan.rejected', $locked, ['status' => PlanStatus::PendingApproval->value], [
                'status' => PlanStatus::Draft->value,
                'note' => $note,
            ]);
            $this->notifier->planDecided('plan.rejected', $locked, $submitter, $actor);

            return $locked;
        });
    }

    public function cancel(DistributionPlan $plan, User $actor, string $note): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $actor, $note) {
            $locked = $this->lockIn($plan, [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active]);
            $from = $locked->status;

            if ($from === PlanStatus::Active) {
                $started = $locked->trips()->whereNotIn('status', [TripStatus::Planned, TripStatus::Assigned, TripStatus::Cancelled])->pluck('code');
                if ($started->isNotEmpty()) {
                    throw ApiProblem::of('PLAN_TRIPS_UNDER_WAY', ['trips' => $started->implode(', ')]);
                }

                // Only requests this plan still carries, and never one that now belongs to another live plan.
                $requestIds = $locked->shipments()->where('status', '!=', ShipmentStatus::Cancelled)->pluck('distribution_request_id')->unique();
                $elsewhere = Shipment::query()->whereIn('distribution_request_id', $requestIds)
                    ->whereHas('plan', fn ($q) => $q->whereIn('status', PlanBuilder::LIVE_STATUSES)->whereKeyNot($locked->id))
                    ->pluck('distribution_request_id')->unique()->all();

                DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->lockForUpdate()->get()
                    ->filter(fn (DistributionRequest $r) => $r->status === RequestStatus::Planned && ! in_array($r->id, $elsewhere, true))
                    ->each(fn (DistributionRequest $r) => $this->requests->transition($r, RequestStatus::Validated, $actor, "Plan {$locked->code} cancelled: {$note}"));
            }

            $locked->trips()->where('status', '!=', TripStatus::Cancelled)->update(['status' => TripStatus::Cancelled]);
            $locked->shipments()->where('status', '!=', ShipmentStatus::Cancelled)->update(['status' => ShipmentStatus::Cancelled]);
            $locked->update(['status' => PlanStatus::Cancelled]);
            // Pending change requests die with the plan (FR-017): each is audited and its requester notified.
            PlanChangeRequest::query()->where('plan_id', $locked->id)->where('status', PlanChangeStatus::Pending)
                ->orderBy('id')->lockForUpdate()->get()
                ->each(function (PlanChangeRequest $change) use ($actor, $note) {
                    $change->update(['status' => PlanChangeStatus::Cancelled, 'decided_by' => $actor->id, 'decided_at' => now(),
                        'decision_note' => "Plan cancelled: {$note}"]);
                    AuditLogger::record('plan_change.cancelled', $change, ['status' => PlanChangeStatus::Pending->value],
                        ['status' => PlanChangeStatus::Cancelled->value, 'note' => "Plan cancelled: {$note}"]);
                    PlanChangeDecided::dispatch($change);
                });

            AuditLogger::record('plan.cancelled', $locked, ['status' => $from->value], ['status' => PlanStatus::Cancelled->value, 'note' => $note]);

            return $locked;
        });
    }

    /**
     * Separation of duties on the locked row (APR-0005 D-04): the approver is not the creator, the
     * submitter, or anyone who edited the plan (from the audit trail). Re-checked here because the
     * policy ran on an unlocked model before the transaction. A Super Admin is exempt.
     */
    private function assertIndependentApprover(DistributionPlan $plan, User $actor): void
    {
        if ($plan->submitted_by !== null && ! $actor->needsPlanApproval()) {
            return;
        }
        $editors = PlanEditorTrail::editorIds($plan);

        if ($plan->submitted_by === null || in_array($actor->id, [$plan->created_by, $plan->submitted_by, ...$editors], true)) {
            throw ApiProblem::of('SOD_OWN_PLAN');
        }
    }

    /** @param  PlanStatus[]  $allowed */
    private function lockIn(DistributionPlan $plan, array $allowed): DistributionPlan
    {
        $locked = DistributionPlan::query()->lockForUpdate()->findOrFail($plan->id);

        if (! in_array($locked->status, $allowed, true)) {
            throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $locked->status->value]);
        }

        return $locked;
    }

    /**
     * Requests must still be validated and in no other live plan (same rule as PlanBuilder).
     *
     * @return Collection<int, DistributionRequest>
     */
    private function lockAndRecheckRequests(DistributionPlan $plan): Collection
    {
        $requestIds = $plan->shipments()->where('status', '!=', ShipmentStatus::Cancelled)->pluck('distribution_request_id')->unique()->sort()->values();
        $requests = DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->lockForUpdate()->get();

        $problems = $requests->reject(fn (DistributionRequest $r) => $r->status === RequestStatus::Validated)
            ->map(fn (DistributionRequest $r) => Language::pick("Permintaan {$r->code} berstatus ".Language::term($r->status->value).'.', "Request {$r->code} is ".Language::term($r->status->value).'.'));

        $taken = Shipment::query()->with('plan:id,code')
            ->whereIn('distribution_request_id', $requestIds)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', PlanBuilder::LIVE_STATUSES)->whereKeyNot($plan->id))
            ->get()->unique('distribution_request_id')
            ->map(fn (Shipment $s) => Language::pick('Permintaan ', 'Request ').$requests->firstWhere('id', $s->distribution_request_id)?->code.Language::pick(" juga ada di rencana {$s->plan->code}.", " is also in plan {$s->plan->code}."));

        $problems = $problems->merge($taken)->values();
        if ($problems->isNotEmpty()) {
            throw ApiProblem::of('REQUESTS_CHANGED');
        }

        return $requests;
    }

    /** Serialises concurrent approvals that use the same vehicles or crew (no double booking by race). */
    private function lockResources(DistributionPlan $plan): void
    {
        $trips = $this->activeTrips($plan);
        Vehicle::query()->whereIn('id', $trips->pluck('vehicle_id')->filter()->unique())->orderBy('id')->lockForUpdate()->get();
        CrewMember::query()->whereIn('id', TripCrew::query()->whereIn('trip_id', $trips->pluck('id'))->pluck('crew_member_id')->unique())
            ->orderBy('id')->lockForUpdate()->get();
    }

    /** @return Collection<int, Trip> */
    private function activeTrips(DistributionPlan $plan): Collection
    {
        return $plan->trips()->whereNotIn('status', [TripStatus::Cancelled, TripStatus::Closed])->get();
    }

    /** @param  Collection<int, ConstraintViolation>  $violations */
    private function blockOnErrors(DistributionPlan $plan, Collection $violations, string $action): void
    {
        $errors = $violations->filter->isError();
        if ($errors->isNotEmpty()) {
            $this->refuse(Language::pick("Rencana {$plan->code} tidak dapat ".($action === 'approved' ? 'disetujui' : 'diajukan').": {$errors->count()} aturan dilanggar.", "Plan {$plan->code} cannot be {$action}: {$errors->count()} rule(s) broken."), $violations);
        }
    }

    /** @param  Collection<int, ConstraintViolation>  $violations */
    private function refuse(string $message, Collection $violations): never
    {
        ConstraintRefusal::throw($message, $violations);
    }
}
