<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Services\RequestService;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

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
    ) {}

    public function submit(DistributionPlan $plan, User $actor, bool $acknowledgeWarnings): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $actor, $acknowledgeWarnings) {
            $locked = $this->lockIn($plan, [PlanStatus::Draft]);
            $this->lockAndRecheckRequests($locked);

            $violations = $this->checker->check($locked);
            $this->blockOnErrors($locked, $violations, 'submitted');

            $warnings = $violations->reject->isError();
            if ($warnings->isNotEmpty() && ! $acknowledgeWarnings) {
                $this->refuse("Plan {$locked->code} has {$warnings->count()} warning(s); acknowledge them to submit.", $violations);
            }

            $locked->update(['status' => PlanStatus::PendingApproval, 'submitted_by' => $actor->id, 'submitted_at' => now()]);
            AuditLogger::record('plan.submitted', $locked, ['status' => PlanStatus::Draft->value], [
                'status' => PlanStatus::PendingApproval->value,
                'acknowledged_warnings' => $warnings->pluck('code')->values()->all(),
            ]);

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
                throw new ConflictHttpException("Plan {$locked->code} changed after you opened it; review it again before approving.");
            }
            $this->assertIndependentApprover($locked, $actor);
            $requests = $this->lockAndRecheckRequests($locked);
            $this->lockResources($locked);

            $violations = $this->checker->check($locked);
            $this->blockOnErrors($locked, $violations, 'approved');

            $locked->update(['status' => PlanStatus::Active, 'approved_by' => $actor->id, 'approved_at' => now()]);
            $this->activeTrips($locked)->each(fn (Trip $trip) => $trip->update(['status' => TripStatus::Planned]));

            foreach ($requests as $request) {
                $this->requests->transition($request, RequestStatus::Planned, $actor, "Planned in {$locked->code}");
            }

            PlanVersion::create([
                'plan_id' => $locked->id,
                'version' => $locked->version,
                'snapshot' => $this->snapshot($locked->fresh(), $violations),
                'created_by' => $actor->id,
            ]);

            AuditLogger::record('plan.approved', $locked, ['status' => PlanStatus::PendingApproval->value], [
                'status' => PlanStatus::Active->value,
                'version' => $locked->version,
                'note' => $note,
                'warnings' => $violations->pluck('code')->values()->all(),
            ]);

            return $locked;
        });
    }

    public function reject(DistributionPlan $plan, User $actor, string $note): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $note) {
            $locked = $this->lockIn($plan, [PlanStatus::PendingApproval]);
            $locked->update(['status' => PlanStatus::Draft, 'submitted_by' => null, 'submitted_at' => null]);
            AuditLogger::record('plan.rejected', $locked, ['status' => PlanStatus::PendingApproval->value], [
                'status' => PlanStatus::Draft->value,
                'note' => $note,
            ]);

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
                    throw new ConflictHttpException("Plan {$locked->code} has trips already under way ({$started->implode(', ')}); use a controlled change instead.");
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

            AuditLogger::record('plan.cancelled', $locked, ['status' => $from->value], ['status' => PlanStatus::Cancelled->value, 'note' => $note]);

            return $locked;
        });
    }

    /**
     * Separation of duties on the locked row (APR-0005 D-04): the approver is not the creator, the
     * submitter, or anyone who edited the plan (from the audit trail). Re-checked here because the
     * policy ran on an unlocked model before the transaction.
     */
    private function assertIndependentApprover(DistributionPlan $plan, User $actor): void
    {
        $editors = AuditLog::query()
            ->where('entity_type', $plan->getMorphClass())
            ->where('entity_id', $plan->id)
            ->whereIn('action', ['plan.created', 'plan.updated'])
            ->pluck('actor_user_id')
            ->all();

        if ($plan->submitted_by === null || in_array($actor->id, [$plan->created_by, $plan->submitted_by, ...$editors], true)) {
            throw new AccessDeniedHttpException('The approver must not have built, edited or submitted this plan.');
        }
    }

    /** @param  PlanStatus[]  $allowed */
    private function lockIn(DistributionPlan $plan, array $allowed): DistributionPlan
    {
        $locked = DistributionPlan::query()->lockForUpdate()->findOrFail($plan->id);

        if (! in_array($locked->status, $allowed, true)) {
            throw new ConflictHttpException("Plan {$locked->code} is {$locked->status->value}; the action no longer applies.");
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
            ->map(fn (DistributionRequest $r) => "Request {$r->code} is {$r->status->value}.");

        $taken = Shipment::query()->with('plan:id,code')
            ->whereIn('distribution_request_id', $requestIds)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', PlanBuilder::LIVE_STATUSES)->whereKeyNot($plan->id))
            ->get()->unique('distribution_request_id')
            ->map(fn (Shipment $s) => 'Request '.$requests->firstWhere('id', $s->distribution_request_id)?->code." is also in plan {$s->plan->code}.");

        $problems = $problems->merge($taken)->values();
        if ($problems->isNotEmpty()) {
            throw new ConflictHttpException('Requests changed since planning: '.$problems->implode(' '));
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
            $this->refuse("Plan {$plan->code} cannot be {$action}: {$errors->count()} constraint error(s).", $violations);
        }
    }

    /** @param  Collection<int, ConstraintViolation>  $violations */
    private function refuse(string $message, Collection $violations): never
    {
        throw new HttpResponseException(response()->json([
            'message' => $message,
            'validation' => [
                'errors' => $violations->filter->isError()->count(),
                'warnings' => $violations->reject->isError()->count(),
                'violations' => $violations->map->toArray()->values()->all(),
            ],
        ], 422));
    }

    /**
     * Immutable record of what was approved (FR-017 audit/revert).
     *
     * @param  Collection<int, ConstraintViolation>  $violations
     * @return array<string, mixed>
     */
    private function snapshot(DistributionPlan $plan, Collection $violations): array
    {
        $plan->load(['shipments.request:id,code', 'trips.vehicle:id,plate_no', 'trips.crew', 'trips.jobs.shipment:id,code', 'trips.stops']);

        return [
            'plan' => ['code' => $plan->code, 'version' => $plan->version, 'notes' => $plan->notes,
                'created_by' => $plan->created_by, 'submitted_by' => $plan->submitted_by, 'approved_by' => $plan->approved_by],
            'shipments' => $plan->shipments->map(fn (Shipment $s) => [
                'code' => $s->code, 'request' => $s->request?->code, 'status' => $s->status->value, 'planned_qty' => $s->planned_qty,
            ])->values()->all(),
            'trips' => $plan->trips->map(fn (Trip $t) => [
                'code' => $t->code, 'status' => $t->status->value, 'vehicle' => $t->vehicle?->plate_no, 'vehicle_id' => $t->vehicle_id,
                'trip_date' => $t->trip_date->toDateString(), 'shift' => $t->shift,
                'scheduled_depart_at' => $t->scheduled_depart_at?->toIso8601String(),
                'planned_arrival_at' => $t->planned_arrival_at?->toIso8601String(),
                'planned_return_at' => $t->planned_return_at?->toIso8601String(),
                'crew' => $t->crew->map(fn (TripCrew $c) => ['crew_member_id' => $c->crew_member_id, 'role' => $c->role->value])->values()->all(),
                'jobs' => $t->jobs->map(fn ($j) => ['seq' => $j->seq, 'shipment' => $j->shipment?->code])->values()->all(),
                'stops' => $t->stops->map(fn ($s) => ['seq' => $s->seq, 'role' => $s->role->value, 'label' => $s->label, 'planned_arrival_at' => $s->planned_arrival_at?->toIso8601String()])->values()->all(),
            ])->values()->all(),
            'violations_at_approval' => $violations->map->toArray()->values()->all(),
        ];
    }
}
