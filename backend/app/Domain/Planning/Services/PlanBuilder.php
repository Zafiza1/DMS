<?php

namespace App\Domain\Planning\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Saves a draft Distribution Plan from a validated document (T-026): shipments split request lines
 * (FR-016), trips consolidate shipments with vehicle, crew, schedule and ordered stops (FR-012/015).
 *
 * A draft is not executed work, so saving replaces its shipments and trips as a whole. Codes, status,
 * version and actors are set here, never from input. `trips.driver_id` is derived from the trip's
 * driver crew row (its login, if any); `trip_crew` stays authoritative.
 */
class PlanBuilder
{
    public function __construct(private readonly CodeSequence $codes) {}

    /** @param  array<string, mixed>  $document  validated PlanRequest data */
    public function create(array $document, User $actor): DistributionPlan
    {
        return DB::transaction(function () use ($document, $actor) {
            $plan = DistributionPlan::create([
                'code' => $this->codes->next('DP'),
                'status' => PlanStatus::Draft,
                'version' => 1,
                'notes' => $document['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->writeStructure($plan, $document);
            AuditLogger::record('plan.created', $plan, null, $this->auditSummary($plan));

            return $plan;
        });
    }

    /** @param  array<string, mixed>  $document  validated PlanRequest data */
    public function update(DistributionPlan $plan, array $document): DistributionPlan
    {
        return DB::transaction(function () use ($plan, $document) {
            $locked = DistributionPlan::query()->lockForUpdate()->findOrFail($plan->id);
            if (! $locked->isEditable()) {
                throw new LogicException("Plan {$locked->code} is {$locked->status->value}; only drafts are edited (APR-0005 D-01).");
            }

            $before = $this->auditSummary($locked);
            $this->clearStructure($locked);
            $locked->update(['notes' => $document['notes'] ?? $locked->notes]);
            $this->writeStructure($locked, $document);
            AuditLogger::record('plan.updated', $locked, $before, $this->auditSummary($locked));

            return $locked;
        });
    }

    private function clearStructure(DistributionPlan $plan): void
    {
        $tripIds = $plan->trips()->pluck('id');
        TripJob::query()->whereIn('trip_id', $tripIds)->delete();
        Trip::query()->whereIn('id', $tripIds)->delete(); // stops and crew cascade
        $plan->shipments()->delete();
    }

    /** @param  array<string, mixed>  $document */
    private function writeStructure(DistributionPlan $plan, array $document): void
    {
        $shipmentsByKey = [];
        $seqPerRequest = [];

        foreach ($document['shipments'] as $line) {
            $requestId = $line['distribution_request_id'];
            $seqPerRequest[$requestId] = ($seqPerRequest[$requestId] ?? 0) + 1;

            $shipmentsByKey[$line['key']] = Shipment::create([
                'code' => $this->codes->next('SHP'),
                'plan_id' => $plan->id,
                'distribution_request_id' => $requestId,
                'seq' => $seqPerRequest[$requestId],
                'planned_qty' => array_map(fn (array $l) => [
                    'request_item_id' => $l['request_item_id'],
                    'qty' => (float) $l['qty'],
                ], $line['planned_qty']),
                'status' => 'pending',
            ]);
        }

        foreach ($document['trips'] as $tripData) {
            $crew = collect($tripData['crew']);
            $driverMemberId = $crew->firstWhere('role', CrewRole::Driver->value)['crew_member_id'] ?? null;

            $trip = Trip::create([
                'code' => $this->codes->next('TRIP'),
                'plan_id' => $plan->id,
                'vehicle_id' => $tripData['vehicle_id'] ?? null,
                'driver_id' => $driverMemberId ? CrewMember::query()->whereKey($driverMemberId)->value('user_id') : null,
                'status' => 'draft',
                'trip_date' => $tripData['trip_date'],
                'shift' => $tripData['shift'] ?? null,
                'scheduled_depart_at' => $tripData['scheduled_depart_at'] ?? null,
                'planned_arrival_at' => $tripData['planned_arrival_at'] ?? null,
                'planned_return_at' => $tripData['planned_return_at'] ?? null,
            ]);

            foreach ($crew as $member) {
                $trip->crew()->create(['crew_member_id' => $member['crew_member_id'], 'role' => $member['role']]);
            }

            foreach (array_values($tripData['stops']) as $i => $stop) {
                $trip->stops()->create([
                    'seq' => $i + 1,
                    'role' => $stop['role'],
                    'label' => $stop['label'],
                    'request_location_id' => $stop['request_location_id'] ?? null,
                    'planned_arrival_at' => $stop['planned_arrival_at'] ?? null,
                ]);
            }

            foreach (array_values($tripData['shipment_keys']) as $i => $key) {
                $shipment = $shipmentsByKey[$key];
                TripJob::create([
                    'trip_id' => $trip->id,
                    'shipment_id' => $shipment->id,
                    'distribution_request_id' => $shipment->distribution_request_id, // always the shipment's request
                    'seq' => $i + 1,
                ]);
            }
        }
    }

    /** @return array<string, mixed> */
    private function auditSummary(DistributionPlan $plan): array
    {
        return [
            'code' => $plan->code,
            'shipments' => $plan->shipments()->pluck('code')->all(),
            'trips' => $plan->trips()->pluck('code')->all(),
            'requests' => $plan->shipments()->distinct()->pluck('distribution_request_id')->all(),
        ];
    }
}
