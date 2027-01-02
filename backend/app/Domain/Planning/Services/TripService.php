<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Services\RequestService;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Trip assign and cancel (T-063; FR-012/023, R-2, SR-76).
 *
 * Both lock the plan row first (lock order plan, trip, requests), re-check the plan status on the locked row
 * and write one `plan.trip_*` audit row in the same transaction: the plan editor trail (PlanEditorTrail)
 * counts the actor, so someone who assigns or cancels a trip cannot approve that plan afterwards (SOD-03).
 * Both bump the plan's `updated_at`, the token an approver reviewed, so an approval of a version that was
 * edited meanwhile is refused (409).
 */
class TripService
{
    /** Trip statuses before departure; anything later has started and cannot be cancelled. */
    private const NOT_STARTED = [TripStatus::Draft, TripStatus::Planned, TripStatus::Assigned, TripStatus::Ready];

    public function __construct(
        private readonly RequestService $requests,
        private readonly PlanSnapshot $snapshots,
        private readonly PlanConstraintChecker $checker,
        private readonly DeliveryProgress $progress,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated AssignTripRequest data
     */
    public function assign(Trip $trip, User $actor, array $data): Trip
    {
        return DB::transaction(function () use ($trip, $actor, $data) {
            $plan = $this->lockPlan($trip, [PlanStatus::Draft]);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || ! $current->hasPermission('trip:assign')) {
                throw ApiProblem::of('FORBIDDEN');
            }
            if (! $plan->updated_at->equalTo(Carbon::parse($data['expected_updated_at']))) {
                throw ApiProblem::of('CONFLICT');
            }
            $locked = $this->lockTrip($trip, $plan);
            if ($locked->status === TripStatus::Cancelled) {
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $locked->status->value]);
            }

            $before = $this->summary($locked);

            $fields = array_intersect_key($data, array_flip(['vehicle_id', 'trip_date', 'shift', 'scheduled_depart_at', 'planned_arrival_at', 'planned_return_at']));
            if (array_key_exists('crew', $data)) {
                $locked->crew()->delete();
                foreach ($data['crew'] as $member) {
                    $locked->crew()->create(['crew_member_id' => $member['crew_member_id'], 'role' => $member['role']]);
                }
                $driverMemberId = collect($data['crew'])->firstWhere('role', CrewRole::Driver->value)['crew_member_id'] ?? null;
                $fields['driver_id'] = $driverMemberId ? CrewMember::query()->whereKey($driverMemberId)->value('user_id') : null;
            }
            $locked->update($fields);

            if (array_key_exists('stop_order', $data)) {
                $this->reorderStops($locked, $data['stop_order']);
            }

            $this->touch($plan);
            AuditLogger::record('plan.trip_assigned', $plan, ['trip' => $locked->code] + $before, ['trip' => $locked->code] + $this->summary($locked->fresh()));

            return $locked->fresh(['crew', 'stops']);
        });
    }

    /** R-2: the policy decided who may cancel by plan status; here the locked rows decide what is still possible. */
    public function cancel(Trip $trip, User $actor, string $note): Trip
    {
        return DB::transaction(function () use ($trip, $actor, $note) {
            $plan = $this->lockPlan($trip, [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active]);
            $current = $actor->fresh();
            if ($current === null || ! $current->is_active || ! $current->hasPermission('trip:cancel')
                || ($plan->status === PlanStatus::Active && ! $current->hasPermission('plan:approve'))) {
                throw ApiProblem::of('FORBIDDEN');
            }

            $locked = $this->lockTrip($trip, $plan);
            if ($locked->status === TripStatus::Cancelled) {
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if (! in_array($locked->status, self::NOT_STARTED, true)) {
                throw ApiProblem::of('TRIP_STARTED', ['trip' => $locked->code]);
            }

            if ($plan->status === PlanStatus::Active
                && ! Trip::query()->where('plan_id', $plan->id)->whereKeyNot($locked->id)->where('status', '!=', TripStatus::Cancelled)->exists()) {
                // Default, product owner to confirm: the last live trip of an active plan is cancelled with the plan.
                throw ApiProblem::of('TRIP_STATE_INVALID', ['status' => 'last_live_trip'], [[
                    'field' => 'trip', 'issue' => 'LAST_LIVE_TRIP', 'message' => Language::pick('Ini perjalanan terakhir yang masih aktif. Batalkan rencana, bukan perjalanannya.', 'This is the last live trip. Cancel the plan, not the trip.'),
                ]]);
            }

            $shipmentIds = TripJob::query()->where('trip_id', $locked->id)->pluck('shipment_id')->unique()->values();
            $requestIds = Shipment::query()->whereIn('id', $shipmentIds)->pluck('distribution_request_id')->unique()->sort()->values();
            DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->lockForUpdate()->get();

            TripJob::query()->where('trip_id', $locked->id)->update(['status' => TripJobStatus::Cancelled]);
            Shipment::query()->whereIn('id', $shipmentIds)->update(['status' => ShipmentStatus::Cancelled]);
            $from = $locked->status;
            $locked->update(['status' => TripStatus::Cancelled]);

            $released = [];
            if ($plan->status === PlanStatus::Active) {
                $released = $this->releaseRequests($plan, $requestIds->all(), $actor, "Trip {$locked->code} cancelled: {$note}");
                // A request whose other trips are done no longer waits for this one.
                $this->progress->settle($requestIds->all(), $actor);
            }

            $this->touch($plan);
            if ($plan->status === PlanStatus::Active) {
                // Same as an approved change: a new version, so changes pinned to the old base_version go stale (PLAN_CHANGE_STALE).
                $fromVersion = $plan->version;
                $plan->update(['version' => $fromVersion + 1]);
                $this->snapshots->record($plan, $actor, $this->checker->check(DistributionPlan::query()->findOrFail($plan->id)), [
                    'id' => null, 'kind' => 'trip_cancel', 'reason' => $note, 'trip' => $locked->code,
                    'requested_by' => $actor->id, 'decided_by' => $actor->id, 'from_version' => $fromVersion,
                ]);
            }
            AuditLogger::record('plan.trip_cancelled', $plan, ['trip' => $locked->code, 'status' => $from->value], [
                'trip' => $locked->code, 'status' => TripStatus::Cancelled->value, 'plan_status' => $plan->status->value,
                'note' => $note, 'version' => $plan->version, 'shipments' => $shipmentIds->count(), 'requests_released' => $released,
            ]);

            return $locked;
        });
    }

    /**
     * Requests of an active plan that no longer have a live shipment anywhere go back to validated.
     *
     * @param  list<string>  $requestIds
     * @return list<string> codes of the requests released
     */
    private function releaseRequests(DistributionPlan $plan, array $requestIds, User $actor, string $reason): array
    {
        $released = [];
        foreach (DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->get() as $request) {
            $stillLive = Shipment::query()->where('distribution_request_id', $request->id)
                ->where('status', '!=', ShipmentStatus::Cancelled)
                ->whereHas('plan', fn ($q) => $q->whereIn('status', PlanBuilder::LIVE_STATUSES))
                ->exists();
            if (! $stillLive && $request->status === RequestStatus::Planned) {
                $this->requests->transition($request, RequestStatus::Validated, $actor, $reason);
                $released[] = $request->code;
            }
        }

        return $released;
    }

    /** @param  PlanStatus[]  $allowed */
    private function lockPlan(Trip $trip, array $allowed): DistributionPlan
    {
        $plan = DistributionPlan::query()->lockForUpdate()->findOrFail($trip->plan_id);
        if (! in_array($plan->status, $allowed, true)) {
            throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $plan->status->value]);
        }

        return $plan;
    }

    private function lockTrip(Trip $trip, DistributionPlan $plan): Trip
    {
        return Trip::query()->where('plan_id', $plan->id)->lockForUpdate()->findOrFail($trip->id);
    }

    /** @param  list<string>  $order  stop ids, exactly the trip's stops */
    private function reorderStops(Trip $trip, array $order): void
    {
        $ids = $trip->stops()->pluck('id')->all();
        if (count($order) !== count($ids) || array_diff($order, $ids) !== []) {
            throw ValidationException::withMessages(['stop_order' => [Language::pick('Urutan titik harus memuat setiap titik perjalanan ini tepat satu kali.', 'The stop order must list each stop of this trip exactly once.')]]);
        }
        // Two passes keep the (trip, seq) uniqueness satisfied while the numbers swap.
        foreach ($order as $i => $id) {
            $trip->stops()->whereKey($id)->update(['seq' => 1000 + $i]);
        }
        foreach ($order as $i => $id) {
            $trip->stops()->whereKey($id)->update(['seq' => $i + 1]);
        }
    }

    /** The concurrency token must change on every save, even within the same second (as PlanBuilder::update). */
    private function touch(DistributionPlan $plan): void
    {
        $next = now()->startOfSecond();
        if ($next->lessThanOrEqualTo($plan->updated_at)) {
            $next = $plan->updated_at->copy()->addSecond();
        }
        $plan->updated_at = $next;
        $plan->save();
    }

    /** @return array<string, mixed> */
    private function summary(Trip $trip): array
    {
        return [
            'vehicle_id' => $trip->vehicle_id,
            'trip_date' => $trip->trip_date?->toDateString(),
            'shift' => $trip->shift,
            'scheduled_depart_at' => $trip->scheduled_depart_at?->toIso8601String(),
            'crew' => $trip->crew()->get()->map(fn ($c) => ['crew_member_id' => $c->crew_member_id, 'role' => $c->role->value])->sortBy('crew_member_id')->values()->all(),
            'stops' => $trip->stops()->pluck('id')->all(),
        ];
    }
}
