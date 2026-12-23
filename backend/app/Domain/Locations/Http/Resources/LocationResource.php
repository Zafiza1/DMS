<?php

namespace App\Domain\Locations\Http\Resources;

use App\Domain\Locations\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Location */
class LocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type->value,
            'address' => $this->address,
            'city' => $this->city,
            'region' => $this->region,
            'latitude' => $this->latitude === null ? null : (float) $this->latitude,
            'longitude' => $this->longitude === null ? null : (float) $this->longitude,
            // Contact is confidential (SECURITY-PLAN 6.1); every `location:view` holder needs it to pick a stop.
            'contactName' => $this->contact_name,
            'contactPhone' => $this->contact_phone,
            'timeWindowStart' => $this->time_window_start === null ? null : substr($this->time_window_start, 0, 5),
            'timeWindowEnd' => $this->time_window_end === null ? null : substr($this->time_window_end, 0, 5),
            'accessNotes' => $this->access_notes,
            'isActive' => $this->is_active,
            'erpPartnerCode' => $this->erp_partner_code,
            'company' => $this->company,
            'source' => $this->source->value,
            'createdViaRequestId' => $this->created_via_request_id,
            // Only the detail endpoint loads the count (no per-row query in the list).
            'usedByRequests' => $this->when(isset($this->resource->used_by_requests), fn () => (int) $this->used_by_requests),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
