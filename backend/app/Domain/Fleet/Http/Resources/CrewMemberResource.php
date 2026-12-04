<?php

namespace App\Domain\Fleet\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CrewMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role->value,
            'phone' => $this->phone,
            'licenseNo' => $this->license_no,
            'isActive' => $this->is_active,
            'hasLogin' => $this->user_id !== null,
            'userId' => $this->user_id,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
