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
use App\Domain\Readiness\Models\TripLoadingLine;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Shared\Services\CodeSequence;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves a draft Distribution Plan from a validated document (T-026): shipments split request lines
 * (FR-016), trips consolidate shipments with vehicle, crew, schedule and ordered stops (FR-012/015).
 *
 * - A draft is not executed work, so saving replaces its shipments and trips; their codes stay
 *   stable when the document reuses an existing code as the item's `key` (ids do change).
 * - The requests are locked and re-checked inside the transaction (validated, in no other live plan),
 *   so two concurrent saves cannot plan the same request twice.
 * - PATCH carries `expected_updated_at`; a stale document is refused with 409 (no silent overwrite).
 * - Codes, status, version and actors are set here, never from input; `trips.driver_id` is derived
 *   from the trip's driver crew row (its login, if any) and `trip_crew` stays authoritative.
 */
class PlanBuilder
{
    /** Plan statuses that still hold their requests. */
    public const LIVE_STATUSES = [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active];

    public function __construct(private readonly CodeSequence $codes) {}

    /** @param  array<string, mixed>  $document  validated PlanRequest data */
    public function create(array $document, User $actor): DistributionPlan
    {
        return DB::transaction(function () use ($document, $actor) {
            $this->lockAndRecheckRequests($document, null);

            $plan = DistributionPlan::create([
                'code' => $this->codes->next('DP'),
                'status' => PlanStatus::Draft,
                'version' => 1,
                'notes' => $document['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->writeStructure($plan, $document, [], []);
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
                throw ApiProblem::of('PLAN_STATE_INVALID', ['status' => $locked->status->value]);
            }
            if (! $locked->updated_at->equalTo(Carbon::parse($document['expected_updated_at']))) {
                throw ApiProblem::of('CONFLICT');
            }

            $this->lockAndRecheckRequests($document, $locked);

            $before = $this->auditSummary($locked);
            $shipmentCodes = $locked->shipments()->pluck('code')->all();
            $tripCodes = $locked->trips()->pluck('code')->all();
            $this->clearStructure($locked);

            if (array_key_exists('notes', $document)) {
                $locked->notes = $document['notes'];
            }
            // The concurrency token must change on every save, even within the same second.
            $next = now()->startOfSecond(); // timestamps are stored to the second
            if ($next->lessThanOrEqualTo($locked->updated_at)) {
                $next = $locked->updated_at->copy()->addSecond();
            }
            $locked->updated_at = $next;
            $locked->save();

            $this->writeStructure($locked, $document, $shipmentCodes, $tripCodes);
            // Files of a trip that is no longer in the plan go with it (one by one: the model event removes the file).
            $locked->loadingDocuments()->whereNotIn('trip_code', $locked->trips()->pluck('code'))->get()->each->delete();
            TripLoadingLine::query()->where('plan_id', $locked->id)->whereNotIn('trip_code', $locked->trips()->pluck('code'))->delete();
            AuditLogger::record('plan.updated', $locked, $before, $this->auditSummary($locked) + ['notes_changed' => array_key_exists('notes', $document)]);

            return $locked;
        });
    }

    /**
     * Re-checks, under row locks, what PlanRequest checked before the transaction.
     *
     * @param  array<string, mixed>  $document
     */
    private function lockAndRecheckRequests(array $document, ?DistributionPlan $plan): void
    {
        $requestIds = collect($document['shipments'])->pluck('distribution_request_id')->unique()->sort()->values();
        $requests = DistributionRequest::query()->whereIn('id', $requestIds)->orderBy('id')->lockForUpdate()->get();

        $errors = [];
        foreach ($requests as $request) {
            if ($request->status !== RequestStatus::Validated) {
                $errors[] = Language::pick("Permintaan {$request->code} berstatus ".Language::term($request->status->value).'; hanya permintaan yang sudah divalidasi yang dapat direncanakan.', "Request {$request->code} is ".Language::term($request->status->value).'; only validated requests can be planned.');
            }
        }

        $taken = Shipment::query()
            ->with('plan:id,code')
            ->whereIn('distribution_request_id', $requestIds)
            ->whereHas('plan', fn ($q) => $q->whereIn('status', self::LIVE_STATUSES)
                ->when($plan, fn ($q) => $q->whereKeyNot($plan->id)))
            ->get();
        foreach ($taken->unique('distribution_request_id') as $shipment) {
            $code = $requests->firstWhere('id', $shipment->distribution_request_id)?->code;
            $errors[] = Language::pick("Permintaan {$code} sudah ada di rencana {$shipment->plan->code}.", "Request {$code} is already in plan {$shipment->plan->code}.");
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['shipments' => $errors]);
        }
    }

    private function clearStructure(DistributionPlan $plan): void
    {
        $tripIds = $plan->trips()->pluck('id');
        TripJob::query()->whereIn('trip_id', $tripIds)->delete();
        Trip::query()->whereIn('id', $tripIds)->delete(); // stops and crew cascade
        $plan->shipments()->delete();
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  string[]  $shipmentCodes  codes of the draft's previous shipments, reused when a key matches
     * @param  string[]  $tripCodes  codes of the draft's previous trips, reused when a key matches
     */
    private function writeStructure(DistributionPlan $plan, array $document, array $shipmentCodes, array $tripCodes): void
    {
        $shipmentsByKey = [];
        $seqPerRequest = [];

        foreach ($document['shipments'] as $line) {
            $requestId = $line['distribution_request_id'];
            $seqPerRequest[$requestId] = ($seqPerRequest[$requestId] ?? 0) + 1;

            $shipmentsByKey[$line['key']] = Shipment::create([
                'code' => in_array($line['key'], $shipmentCodes, true) ? $line['key'] : $this->codes->next('SHP'),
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
            $key = $tripData['key'] ?? null;

            $trip = Trip::create([
                'code' => ($key !== null && in_array($key, $tripCodes, true)) ? $key : $this->codes->next('TRIP'),
                'plan_id' => $plan->id,
                'vehicle_id' => $tripData['vehicle_id'] ?? null,
                'driver_id' => $driverMemberId ? CrewMember::query()->whereKey($driverMemberId)->value('user_id') : null,
                'status' => 'draft',
                'trip_date' => $tripData['trip_date'],
                'shift' => $tripData['shift'] ?? null,
                'scheduled_depart_at' => $tripData['scheduled_depart_at'] ?? null,
                'planned_arrival_at' => $tripData['planned_arrival_at'] ?? null,
                'planned_return_at' => $tripData['planned_return_at'] ?? null,
                'loading_location_id' => $tripData['loading_location_id'] ?? null,
                'loading_point' => $tripData['loading_point'] ?? null,
                'loading_notes' => $tripData['loading_notes'] ?? null,
                'loading_at' => $tripData['loading_at'] ?? null,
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

            foreach (array_values($tripData['shipment_keys']) as $i => $shipmentKey) {
                $shipment = $shipmentsByKey[$shipmentKey];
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
            // Unique in PHP: the relation orders by seq, and PostgreSQL rejects DISTINCT with that ORDER BY.
            'requests' => $plan->shipments()->pluck('distribution_request_id')->unique()->values()->all(),
        ];
    }
}
