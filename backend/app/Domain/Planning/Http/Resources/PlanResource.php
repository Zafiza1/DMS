<?php

namespace App\Domain\Planning\Http\Resources;

use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripCrew;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripLoadingDocument;
use App\Domain\Planning\Models\TripStop;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Plan with its shipments and trips. Exposes operational data only — request codes, not commercial
 * request content; crew names and roles, never crew phone/licence (SECURITY-PLAN §6, T-023 §7a).
 * `validation` is attached by the controller when the plan was just saved or shown in detail.
 */
class PlanResource extends JsonResource
{
    /** @var array{errors: int, warnings: int, violations: list<array<string, mixed>>}|null */
    public ?array $validation = null;

    /** @var array{action: string, note: ?string, at: ?string, by: ?string}|null */
    public ?array $lastDecision = null;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'status' => $this->status->value,
            'version' => $this->version,
            'notes' => $this->notes,
            'createdBy' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            // Actor ids let the UI offer approval only to someone who may give it (SoD; the API decides).
            'createdById' => $this->created_by,
            'submittedById' => $this->submitted_by,
            'submittedBy' => $this->whenLoaded('submitter', fn () => $this->submitter?->name),
            'approvedById' => $this->approved_by,
            'approvedBy' => $this->whenLoaded('approver', fn () => $this->approver?->name),
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'approvedAt' => $this->approved_at?->toIso8601String(),
            // List only: what the plan carries, without loading its trips.
            'summary' => $this->when(isset($this->resource->list_summary), fn () => $this->list_summary),
            'shipments' => $this->whenLoaded('shipments', fn () => $this->shipments->map(fn (Shipment $s) => [
                'id' => $s->id,
                'key' => $s->code, // send back as `key` to keep the code on PATCH
                'code' => $s->code,
                'seq' => $s->seq,
                'status' => $s->status->value,
                'request' => ['id' => $s->distribution_request_id, 'code' => $s->request?->code],
                'plannedQty' => $s->planned_qty,
            ])->values()),
            'trips' => $this->whenLoaded('trips', fn () => $this->trips->sortBy('code')->map(fn (Trip $t) => [
                'id' => $t->id,
                'key' => $t->code,
                'code' => $t->code,
                'spkNo' => $t->spk_no,
                'status' => $t->status->value,
                'tripDate' => $t->trip_date->toDateString(),
                'shift' => $t->shift,
                'scheduledDepartAt' => $t->scheduled_depart_at?->toIso8601String(),
                'plannedArrivalAt' => $t->planned_arrival_at?->toIso8601String(),
                'plannedReturnAt' => $t->planned_return_at?->toIso8601String(),
                'loadingLocation' => $t->loadingLocation ? ['id' => $t->loadingLocation->id, 'code' => $t->loadingLocation->code, 'name' => $t->loadingLocation->name, 'company' => $t->loadingLocation->company] : null,
                'loadingPoint' => $t->loading_point,
                'loadingAt' => $t->loading_at?->toIso8601String(),
                'loadingNotes' => $t->loading_notes,
                'loadingDocuments' => $this->loadingDocuments->where('trip_code', $t->code)->map(fn (TripLoadingDocument $d) => $d->present())->values(),
                'vehicle' => $t->vehicle ? ['id' => $t->vehicle->id, 'plateNo' => $t->vehicle->plate_no, 'type' => $t->vehicle->type] : null,
                'crew' => $t->crew->map(fn (TripCrew $c) => ['crewMemberId' => $c->crew_member_id, 'name' => $c->member?->name, 'role' => $c->role->value])->values(),
                'jobs' => $t->jobs->map(fn (TripJob $j) => ['seq' => $j->seq, 'shipmentId' => $j->shipment_id, 'shipmentKey' => $j->shipment?->code, 'shipmentCode' => $j->shipment?->code, 'requestCode' => $j->shipment?->request?->code, 'status' => $j->status->value])->values(),
                'stops' => $t->stops->map(fn (TripStop $s) => ['seq' => $s->seq, 'role' => $s->role->value, 'label' => $s->label, 'requestLocationId' => $s->request_location_id, 'plannedArrivalAt' => $s->planned_arrival_at?->toIso8601String()])->values(),
            ])->values()),
            'validation' => $this->when($this->validation !== null, fn () => $this->validation),
            // Why the plan went back to draft or was cancelled (from the audit trail).
            'lastDecision' => $this->when($this->lastDecision !== null, fn () => $this->lastDecision),
            'createdAt' => $this->created_at?->toIso8601String(),
            // Concurrency token: send back as `expected_updated_at` on PATCH.
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** @param  array{action: string, note: ?string, at: ?string, by: ?string}|null  $decision */
    public function withLastDecision(?array $decision): static
    {
        $this->lastDecision = $decision;

        return $this;
    }

    /** @param  array{errors: int, warnings: int, violations: list<array<string, mixed>>}  $summary */
    public function withValidation(array $summary): static
    {
        $this->validation = $summary;

        return $this;
    }
}
