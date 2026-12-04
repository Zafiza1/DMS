<?php

namespace App\Domain\Fleet\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plateNo' => $this->plate_no,
            'type' => $this->type,
            'ownership' => $this->ownership->value,
            'capacityWeightKg' => $this->capacity_weight_kg,
            'capacityVolumeM3' => $this->capacity_volume_m3,
            'capacityDims' => $this->capacity_dims,
            'equipment' => $this->equipment ?? [],
            'eligibleCargo' => $this->eligible_cargo ?? [],
            'status' => $this->status->value,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
