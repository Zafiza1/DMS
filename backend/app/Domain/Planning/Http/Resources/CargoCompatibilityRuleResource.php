<?php

namespace App\Domain\Planning\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CargoCompatibilityRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pair' => [$this->class_a->value, $this->class_b->value],
            'isAllowed' => $this->is_allowed,
            'severity' => $this->severity->value,
            'isProvisional' => $this->is_provisional,
            'note' => $this->note,
            'updatedBy' => $this->updated_by,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
