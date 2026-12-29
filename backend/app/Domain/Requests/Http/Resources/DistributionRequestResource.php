<?php

namespace App\Domain\Requests\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistributionRequestResource extends JsonResource
{
    /** Set by the detail endpoint only: the SOD code refusing the viewer a decision, or null. */
    private ?string $viewerSodBlock = null;

    private bool $withViewerSod = false;

    public function withViewerSodBlock(?string $code): static
    {
        $this->viewerSodBlock = $code;
        $this->withViewerSod = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'viewerSodBlock' => $this->when($this->withViewerSod, $this->viewerSodBlock),
            'code' => $this->code,
            'type' => $this->whenLoaded('requestType', fn () => [
                'id' => $this->requestType->id,
                'code' => $this->requestType->code,
                'name' => $this->requestType->name,
            ]),
            'requester' => $this->whenLoaded('requester', fn () => $this->requester ? [
                'id' => $this->requester->id,
                'name' => $this->requester->name,
                'department' => $this->requester->department?->name,
            ] : null),
            // Provenance and intake data (CR-0001): who keyed the request in, and for whom.
            'source' => $this->source,
            'sourceLabel' => $this->source === 'erp' ? 'ERP' : 'Manual',
            'erpPickups' => $this->erp_pickups,
            'enteredBy' => $this->whenLoaded('enteredBy', fn () => $this->enteredBy ? ['id' => $this->enteredBy->id, 'name' => $this->enteredBy->name] : null),
            'requesterName' => $this->requester_name,
            'requesterContact' => $this->requester_contact,
            'channel' => $this->channel,
            'channelRef' => $this->channel_ref,
            'urgentReason' => $this->urgent_reason,
            'departmentId' => $this->department_id,
            'department' => $this->whenLoaded('department', fn () => $this->department?->name),
            'businessRef' => [
                'type' => $this->business_ref_type,
                'no' => $this->business_ref_no,
            ],
            'requestedPriority' => $this->requested_priority?->value,
            'priority' => $this->priority->value,
            'isEmergency' => $this->is_emergency,
            'emergencyReason' => $this->emergency_reason,
            'neededBy' => $this->needed_by?->toIso8601String(),
            'description' => $this->description,
            // Cargo dimensions (CR-0002): null until the Admin enters them; all three > 0 to validate.
            'cargoWeightKg' => $this->cargo_weight_kg,
            'cargoVolumeM3' => $this->cargo_volume_m3,
            'cargoAreaM2' => $this->cargo_area_m2,
            'specialRequirements' => $this->special_requirements,
            'status' => $this->status->value,
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'decidedAt' => $this->decided_at?->toIso8601String(),
            'decisionNote' => $this->decision_note,
            'validatedAt' => $this->validated_at?->toIso8601String(),
            'validatedBy' => $this->whenLoaded('validator', fn () => $this->validator?->name),
            // The live plan (draft/pending/active) holding this request; set by the list query (T-029).
            'linkedPlan' => $this->whenLoaded('linkedPlan', fn () => $this->linkedPlan
                ? ['id' => $this->linkedPlan->id, 'code' => $this->linkedPlan->code, 'status' => $this->linkedPlan->status->value]
                : null),
            'warnings' => RequestWarningResource::collection($this->whenLoaded('openWarnings')),
            'items' => RequestItemResource::collection($this->whenLoaded('items')),
            'locations' => RequestLocationResource::collection($this->whenLoaded('locations')),
            'attachments' => RequestAttachmentResource::collection($this->whenLoaded('attachments')),
            'approvals' => RequestApprovalResource::collection($this->whenLoaded('approvals')),
            'createdAt' => $this->created_at?->toIso8601String(),
            // Echo this value as `expected_updated_at` on the next PATCH (stale answer 409 CONFLICT).
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
