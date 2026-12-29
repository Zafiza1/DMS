<?php

namespace App\Domain\Planning\Changes;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use App\Domain\Planning\Changes\Events\PlanChangeDecided;
use App\Domain\Planning\Changes\Events\PlanChangeRequested;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanChangeKind;
use App\Domain\Planning\Enums\PlanChangeSource;
use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use App\Domain\Planning\Services\PlanSnapshot;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Shared\Services\AppSettings;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Controlled change to an active plan (T-028; FR-017; APR-0005 D-01/D-04; SECURITY-PLAN §5).
 *
 * pending --approve (manager ≠ requester)--> approved  (plan version n+1 + snapshot)
 *    |----reject  (manager ≠ requester)--> rejected
 *    |----cancel  (requester)-----------> cancelled (also when the plan is cancelled)
 *
 * - Requesting dry-runs the change on the plan inside a savepoint and runs the constraint engine:
 *   reference problems → 422, constraint errors → 422 with `validation`, warnings need
 *   acknowledgement. Nothing of the plan changes until approval.
 * - The request is pinned to the plan version it was made against (`base_version`). Approval of a
 *   change whose plan has moved on is refused (409): the requester re-submits against the new version.
 * - Approval locks plan → change → requests → vehicles → crew (same order as plan approval), re-checks
 *   state and separation of duties under the lock, re-applies the change and re-runs the engine; any
 *   error blocks (422, the change stays pending). On success the plan version is bumped and the next
 *   append-only `plan_versions` snapshot is written in the same transaction.
 * - Status, actors, source and resulting version are set here, never from input.
 */
class PlanChangeService
{
    /** Bounds the work (and the jsonb stored) one plan can accumulate while nobody decides. */
    public const MAX_PENDING_PER_PLAN = 20;

    public function __construct(
        private readonly PlanChangeApplier $applier,
        private readonly PlanConstraintChecker $checker,
        private readonly PlanSnapshot $snapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $proposal  shipments / new_shipments / trips / new_trips sections
     * @return array{change: PlanChangeRequest, violations: Collection<int, ConstraintViolation>}
     */
    public function request(DistributionPlan $plan, User $actor, PlanChangeKind $kind, string $reason, int $baseVersion, array $proposal, bool $acknowledgeWarnings): array
    {
        return DB::transaction(function () use ($plan, $actor, $kind, $reason, $baseVersion, $proposal, $acknowledgeWarnings) {
            $locked = $this->lockActivePlan($plan->id);
            if ($locked->version !== $baseVersion) {
                throw ApiProblem::of('CONFLICT');
            }

            $open = PlanChangeRequest::query()->where('plan_id', $locked->id)->where('status', PlanChangeStatus::Pending)->count();
            if ($open >= self::MAX_PENDING_PER_PLAN) {
                throw ApiProblem::of('PLAN_CHANGE_LIMIT_REACHED', ['n' => $open]);
            }

            $violations = $this->dryRun($locked, $kind, $proposal);
            $errors = $violations->filter->isError();
            if ($errors->isNotEmpty()) {
                ConstraintRefusal::throw(Language::pick("Perubahan ini membuat rencana {$locked->code} melanggar {$errors->count()} aturan.", "The change would leave plan {$locked->code} breaking {$errors->count()} rule(s)."), $violations);
            }
            $warnings = $violations->reject->isError();
            if ($warnings->isNotEmpty() && ! $acknowledgeWarnings) {
                ConstraintRefusal::throw(Language::pick("Perubahan ini menimbulkan {$warnings->count()} peringatan; setujui peringatannya untuk mengajukan.", "The change leaves {$warnings->count()} warning(s); acknowledge them to submit it."), $violations);
            }

            $tripIds = collect($proposal['trips'] ?? [])->pluck('trip_id')->unique();
            $shipmentIds = collect($proposal['shipments'] ?? [])->pluck('shipment_id')->unique();

            $change = PlanChangeRequest::create([
                'plan_id' => $locked->id,
                'trip_id' => $tripIds->count() === 1 ? $tripIds->first() : null,
                'shipment_id' => $shipmentIds->count() === 1 ? $shipmentIds->first() : null,
                'kind' => $kind,
                'source' => PlanChangeSource::Planner,
                'reason' => $reason,
                'proposed_change' => ['base_version' => $baseVersion] + $proposal,
                'requested_by' => $actor->id,
                'requested_at' => now(),
                'status' => PlanChangeStatus::Pending,
            ]);

            AuditLogger::record('plan_change.requested', $change, null, [
                'plan' => $locked->code,
                'kind' => $kind->value,
                'base_version' => $baseVersion,
                'acknowledged_warnings' => $warnings->pluck('code')->values()->all(),
            ]);
            // A Super Admin waits for nobody: the change is applied at once.
            if (! $actor->needsPlanApproval()) {
                return ['change' => $this->approve($change, $actor, null)['change'], 'violations' => $violations];
            }
            PlanChangeRequested::dispatch($change);

            return ['change' => $change, 'violations' => $violations];
        });
    }

    /** @return array{change: PlanChangeRequest, plan: DistributionPlan} */
    public function approve(PlanChangeRequest $change, User $actor, ?string $note): array
    {
        return DB::transaction(function () use ($change, $actor, $note) {
            $plan = $this->lockActivePlan($change->plan_id);
            $locked = $this->lockPending($change);
            $this->assertIndependentDecider($locked, $actor);

            $baseVersion = (int) ($locked->proposed_change['base_version'] ?? 0);
            if ($plan->version !== $baseVersion) {
                throw ApiProblem::of('PLAN_CHANGE_STALE');
            }

            $this->lockRequests($plan);
            $proposal = $this->proposal($locked);
            $resources = $this->applier->resources($plan, $proposal);
            Vehicle::query()->whereIn('id', $resources['vehicles'])->orderBy('id')->lockForUpdate()->get();
            CrewMember::query()->whereIn('id', $resources['crew'])->orderBy('id')->lockForUpdate()->get();

            try {
                $summary = $this->applier->apply($plan, $locked->kind, $proposal);
            } catch (ChangeNotApplicable $e) {
                throw ApiProblem::of('PLAN_CHANGE_STALE');
            }

            $violations = $this->checker->check(DistributionPlan::query()->findOrFail($plan->id));
            $errors = $violations->filter->isError();
            if ($errors->isNotEmpty()) {
                ConstraintRefusal::throw(Language::pick("Perubahan tidak dapat disetujui: rencana {$plan->code} akan melanggar {$errors->count()} aturan. Tolak dengan catatan.", "Change cannot be approved: plan {$plan->code} would break {$errors->count()} rule(s). Reject it with a note."), $violations);
            }

            $from = $plan->version;
            $plan->update(['version' => $from + 1]);
            $locked->update([
                'status' => PlanChangeStatus::Approved,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_note' => $note,
                'resulting_plan_version' => $plan->version,
            ]);

            $this->snapshots->record($plan, $actor, $violations, [
                'id' => $locked->id, 'kind' => $locked->kind->value, 'reason' => $locked->reason,
                'requested_by' => $locked->requested_by, 'decided_by' => $actor->id, 'from_version' => $from,
            ]);

            AuditLogger::record('plan_change.approved', $locked, ['status' => PlanChangeStatus::Pending->value], [
                'status' => PlanChangeStatus::Approved->value, 'plan' => $plan->code, 'resulting_plan_version' => $plan->version, 'note' => $note,
            ]);
            AuditLogger::record('plan.changed', $plan, ['version' => $from], [
                'version' => $plan->version, 'change_request' => $locked->id, 'kind' => $locked->kind->value,
                'changed' => $summary, 'warnings' => $violations->pluck('code')->values()->all(),
            ]);
            PlanChangeDecided::dispatch($locked);

            return ['change' => $locked, 'plan' => $plan];
        });
    }

    public function reject(PlanChangeRequest $change, User $actor, string $note): PlanChangeRequest
    {
        return $this->close($change, $actor, PlanChangeStatus::Rejected, $note, function (PlanChangeRequest $locked) use ($actor) {
            $this->assertIndependentDecider($locked, $actor);
        });
    }

    /** The requester withdraws a change that is still pending. */
    public function cancel(PlanChangeRequest $change, User $actor, ?string $note): PlanChangeRequest
    {
        return $this->close($change, $actor, PlanChangeStatus::Cancelled, $note, function (PlanChangeRequest $locked) use ($actor) {
            if ($locked->requested_by !== $actor->id) {
                throw ApiProblem::of('PLAN_CHANGE_ONLY_REQUESTER');
            }
        });
    }

    /** @param  callable(PlanChangeRequest): void  $guard  re-checked on the locked row */
    private function close(PlanChangeRequest $change, User $actor, PlanChangeStatus $to, ?string $note, callable $guard): PlanChangeRequest
    {
        return DB::transaction(function () use ($change, $actor, $to, $note, $guard) {
            DistributionPlan::query()->lockForUpdate()->findOrFail($change->plan_id); // lock order: plan → change
            $locked = $this->lockPending($change);
            $guard($locked);

            $locked->update(['status' => $to, 'decided_by' => $actor->id, 'decided_at' => now(), 'decision_note' => $note]);
            AuditLogger::record("plan_change.{$to->value}", $locked, ['status' => PlanChangeStatus::Pending->value], [
                'status' => $to->value, 'note' => $note,
            ]);
            PlanChangeDecided::dispatch($locked);

            return $locked;
        });
    }

    /**
     * Applies the change inside a savepoint, runs the engine on the result and rolls the savepoint back.
     *
     * @param  array<string, mixed>  $proposal
     * @return Collection<int, ConstraintViolation>
     */
    private function dryRun(DistributionPlan $plan, PlanChangeKind $kind, array $proposal): Collection
    {
        DB::beginTransaction();
        try {
            $this->applier->apply($plan, $kind, $proposal);

            return $this->checker->check(DistributionPlan::query()->findOrFail($plan->id));
        } catch (ChangeNotApplicable $e) {
            throw ValidationException::withMessages($e->problems);
        } finally {
            DB::rollBack();
            $plan->unsetRelations();
        }
    }

    private function lockActivePlan(string $planId): DistributionPlan
    {
        $plan = DistributionPlan::query()->lockForUpdate()->findOrFail($planId);
        if ($plan->status !== PlanStatus::Active) {
            throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $plan->status->value]);
        }

        return $plan;
    }

    private function lockPending(PlanChangeRequest $change): PlanChangeRequest
    {
        $locked = PlanChangeRequest::query()->lockForUpdate()->findOrFail($change->id);
        if ($locked->status !== PlanChangeStatus::Pending) {
            throw ApiProblem::of('PLAN_CHANGE_ALREADY_DECIDED', ['status' => $locked->status->value]);
        }

        return $locked;
    }

    /**
     * Separation of duties on the locked row (APR-0005 D-04): a manager never decides their own request;
     * a Super Admin may.
     * The role is re-read inside the transaction so a manager demoted meanwhile cannot finish a decision.
     */
    private function assertIndependentDecider(PlanChangeRequest $change, User $actor): void
    {
        $current = $actor->fresh();
        if ($current?->is_active && ! $current->needsPlanApproval()) {
            return;
        }
        if ($current === null || ! $current->is_active || ! $current->hasPermission('plan_change:approve')) {
            throw ApiProblem::of('FORBIDDEN');
        }
        if ($change->requested_by === $actor->id) {
            throw ApiProblem::of('SOD_OWN_CHANGE_REQUEST');
        }
        // Q-S7-6 (SEC-08), default off: the decider is also not the plan's creator or submitter.
        if (AppSettings::bool('strict_plan_change_sod') && $this->builtOrSubmitted($change->plan_id, $actor->id)) {
            throw ApiProblem::of('SOD_OWN_PLAN');
        }
    }

    private function builtOrSubmitted(string $planId, string $userId): bool
    {
        return DistributionPlan::query()->whereKey($planId)
            ->where(fn ($q) => $q->where('created_by', $userId)->orWhere('submitted_by', $userId))->exists();
    }

    /** Serialises with request transitions while the plan's structure changes. */
    private function lockRequests(DistributionPlan $plan): void
    {
        $ids = $plan->shipments()->pluck('distribution_request_id')->unique()->sort()->values();
        DistributionRequest::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
    }

    /** @return array<string, mixed> */
    private function proposal(PlanChangeRequest $change): array
    {
        return array_intersect_key($change->proposed_change ?? [], array_flip(['shipments', 'new_shipments', 'trips', 'new_trips']));
    }
}
