<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Fleet\Crew\Services\CrewPresence;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The work order (SPK) of a trip. It exists from the moment the plan is approved; only then the driver and helpers are
 * chosen, from the people who are present that day (owner decision 2026-12-31).
 */
class WorkOrderService
{
    /** Before departure; later the crew belongs to the execution. */
    public const OPEN = [TripStatus::Assigned, TripStatus::Ready];

    public function __construct(
        private readonly CodeSequence $codes,
        private readonly CrewPresence $presence,
        private readonly PlanConstraintChecker $checker,
    ) {}

    public function issue(Trip $trip): void
    {
        if ($trip->spk_no === null) {
            $trip->update(['spk_no' => $this->codes->next('SPK')]);
        }
    }

    public function isOpen(Trip $trip): bool
    {
        return in_array($trip->status, self::OPEN, true) && $trip->actual_depart_at === null && $trip->plan->status === PlanStatus::Active;
    }

    /**
     * People who may be put on this trip now: present today, or on it already; with what stands against each role.
     *
     * @return Collection<int, array{member: CrewMember, present: bool, driver: list<string>, helper: list<string>}>
     */
    public function options(Trip $trip): Collection
    {
        $trip->load(['vehicle', 'plan']);
        $onTrip = $trip->crew()->pluck('crew_member_id')->all();

        return $this->presence->board()
            ->filter(fn (array $row) => $row['present'] || in_array($row['member']->id, $onTrip, true))
            ->map(fn (array $row) => ['member' => $row['member'], 'present' => $row['present']] + collect([CrewRole::Driver, CrewRole::Helper])
                ->mapWithKeys(fn (CrewRole $role) => [$role->value => $this->checker->crewIssues($trip, $row['member'], $role)->filter->isError()->pluck('message')->values()->all()])->all())
            ->values();
    }

    /** @param  list<array{crew_member_id: string, role: string}>  $crew  one driver, and any number of helpers */
    public function assignCrew(Trip $trip, User $actor, array $crew, string $expectedUpdatedAt): Trip
    {
        return DB::transaction(function () use ($trip, $crew, $expectedUpdatedAt) {
            // Lock order as everywhere: plan, trip, crew.
            $plan = DistributionPlan::query()->lockForUpdate()->findOrFail($trip->plan_id);
            $locked = Trip::query()->lockForUpdate()->findOrFail($trip->id);
            $locked->setRelation('plan', $plan);
            if (! $this->isOpen($locked)) {
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if (! $locked->updated_at->equalTo(Carbon::parse($expectedUpdatedAt))) {
                throw ApiProblem::of('CONFLICT');
            }

            $members = CrewMember::query()->whereIn('id', array_column($crew, 'crew_member_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $current = $locked->crew()->with('member')->get();
            $allowed = $this->presence->present()->pluck('id')->merge($current->pluck('crew_member_id'));
            $absent = $members->reject(fn (CrewMember $m) => $allowed->contains($m->id));
            if ($absent->isNotEmpty()) {
                throw ApiProblem::of('CREW_NOT_PRESENT', ['names' => $absent->pluck('name')->sort()->implode(', ')]);
            }

            $locked->load('vehicle');
            $violations = collect($crew)->flatMap(fn (array $row) => $this->checker->crewIssues($locked, $members[$row['crew_member_id']], CrewRole::from($row['role'])));
            if ($violations->contains->isError()) {
                ConstraintRefusal::throw($violations->first->isError()->message, $violations);
            }

            $this->recordRemoved($locked, $current, $members->keys()->all(), $plan->version);
            $before = $this->names($current);
            $locked->crew()->delete();
            foreach ($crew as $row) {
                $locked->crew()->create($row);
            }
            $locked->update(['driver_id' => TripLogins::driverOf($locked)]);
            $locked->touch(); // the field app reads what changed since its last sync
            AuditLogger::record('trip.crew_assigned', $locked, ['crew' => $before], ['crew' => $this->names($locked->crew()->with('member')->get()), 'spk' => $locked->spk_no]);

            return $locked->fresh();
        });
    }

    /**
     * The field app takes the trip off the phone of somebody who is no longer on it.
     *
     * @param  Collection<int, TripCrew>  $current
     * @param  list<string>  $staying
     */
    private function recordRemoved(Trip $trip, Collection $current, array $staying, int $planVersion): void
    {
        foreach ($current->reject(fn (TripCrew $c) => in_array($c->crew_member_id, $staying, true)) as $gone) {
            (new TripAssignmentHistory)->forceFill([
                'trip_id' => $trip->id, 'crew_member_id' => $gone->crew_member_id, 'user_id' => $gone->member?->user_id, 'role' => $gone->role->value,
                'assigned_at' => $gone->created_at ?? now(), 'removed_at' => now(), 'removed_in_plan_version' => $planVersion,
            ])->save();
        }
    }

    /** @param  Collection<int, TripCrew>  $crew  @return list<string> */
    private function names(Collection $crew): array
    {
        return $crew->map(fn (TripCrew $c) => $c->role->value.': '.$c->member?->name)->sort()->values()->all();
    }
}
