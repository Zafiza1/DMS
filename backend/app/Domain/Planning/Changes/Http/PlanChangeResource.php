<?php

namespace App\Domain\Planning\Changes\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Controlled change request (T-028). Ids and codes only; no crew PII (SECURITY-PLAN §6). */
class PlanChangeResource extends JsonResource
{
    /** @var array{errors: int, warnings: int, violations: list<array<string, mixed>>}|null */
    public ?array $validation = null;

    public function toArray(Request $request): array
    {
        $proposal = $this->proposed_change ?? [];

        return [
            'id' => $this->id,
            'plan' => $this->whenLoaded('plan', fn () => ['id' => $this->plan->id, 'code' => $this->plan->code, 'version' => $this->plan->version, 'status' => $this->plan->status->value]),
            'kind' => $this->kind->value,
            'source' => $this->source->value,
            'status' => $this->status->value,
            'reason' => $this->reason,
            'baseVersion' => $proposal['base_version'] ?? null,
            'proposedChange' => array_diff_key($proposal, ['base_version' => true]),
            'tripId' => $this->trip_id,
            'shipmentId' => $this->shipment_id,
            'requestedBy' => $this->whenLoaded('requester', fn () => ['id' => $this->requester->id, 'name' => $this->requester->name]),
            'requestedAt' => $this->requested_at?->toIso8601String(),
            'decidedBy' => $this->whenLoaded('decider', fn () => $this->decider ? ['id' => $this->decider->id, 'name' => $this->decider->name] : null),
            'decidedAt' => $this->decided_at?->toIso8601String(),
            'decisionNote' => $this->decision_note,
            'resultingPlanVersion' => $this->resulting_plan_version,
            'validation' => $this->when($this->validation !== null, fn () => $this->validation),
        ];
    }

    /** @param  array{errors: int, warnings: int, violations: list<array<string, mixed>>}  $summary */
    public function withValidation(array $summary): static
    {
        $this->validation = $summary;

        return $this;
    }
}
