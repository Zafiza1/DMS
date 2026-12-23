<?php

namespace App\Domain\Planning\Services;

use App\Domain\Planning\Constraints\ConstraintViolation;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Models\User;
use Illuminate\Support\Collection;

/** Writes the append-only `plan_versions` record of what was approved (FR-017 audit/revert). */
class PlanSnapshot
{
    /**
     * @param  Collection<int, ConstraintViolation>  $violations  findings at the moment of approval
     * @param  array<string, mixed>|null  $change  the approved change request that produced this version
     */
    public function record(DistributionPlan $plan, User $actor, Collection $violations, ?array $change = null): PlanVersion
    {
        return PlanVersion::create([
            'plan_id' => $plan->id,
            'version' => $plan->version,
            'snapshot' => $this->build($plan->fresh(), $violations, $change),
            'created_by' => $actor->id,
        ]);
    }

    /**
     * @param  Collection<int, ConstraintViolation>  $violations
     * @param  array<string, mixed>|null  $change
     * @return array<string, mixed>
     */
    private function build(DistributionPlan $plan, Collection $violations, ?array $change): array
    {
        $plan->load(['shipments.request:id,code', 'trips.vehicle:id,plate_no', 'trips.crew', 'trips.jobs.shipment:id,code', 'trips.stops']);

        $snapshot = [
            'plan' => ['code' => $plan->code, 'version' => $plan->version, 'notes' => $plan->notes,
                'created_by' => $plan->created_by, 'submitted_by' => $plan->submitted_by, 'approved_by' => $plan->approved_by],
            'shipments' => $plan->shipments->map(fn (Shipment $s) => [
                'code' => $s->code, 'request' => $s->request?->code, 'status' => $s->status->value, 'planned_qty' => $s->planned_qty,
            ])->values()->all(),
            'trips' => $plan->trips->sortBy('code')->map(fn (Trip $t) => [
                'code' => $t->code, 'status' => $t->status->value, 'vehicle' => $t->vehicle?->plate_no, 'vehicle_id' => $t->vehicle_id,
                'trip_date' => $t->trip_date->toDateString(), 'shift' => $t->shift,
                'scheduled_depart_at' => $t->scheduled_depart_at?->toIso8601String(),
                'planned_arrival_at' => $t->planned_arrival_at?->toIso8601String(),
                'planned_return_at' => $t->planned_return_at?->toIso8601String(),
                'loading' => ['location_id' => $t->loading_location_id, 'point' => $t->loading_point, 'at' => $t->loading_at?->toIso8601String(), 'notes' => $t->loading_notes],
                'crew' => $t->crew->sortBy('crew_member_id')->map(fn (TripCrew $c) => ['crew_member_id' => $c->crew_member_id, 'role' => $c->role->value])->values()->all(),
                'jobs' => $t->jobs->map(fn ($j) => ['seq' => $j->seq, 'shipment' => $j->shipment?->code, 'status' => $j->status->value])->values()->all(),
                'stops' => $t->stops->map(fn ($s) => ['seq' => $s->seq, 'role' => $s->role->value, 'label' => $s->label, 'planned_arrival_at' => $s->planned_arrival_at?->toIso8601String()])->values()->all(),
            ])->values()->all(),
            'violations_at_approval' => $violations->map->toArray()->values()->all(),
        ];

        if ($change !== null) {
            $snapshot['change'] = $change;
        }

        return $snapshot;
    }
}
