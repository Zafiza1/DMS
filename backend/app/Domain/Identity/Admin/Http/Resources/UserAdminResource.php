<?php

namespace App\Domain\Identity\Admin\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'departmentId' => $this->department_id,
            'isActive' => (bool) $this->is_active,
            'roles' => $this->roles->pluck('code')->sort()->values()->all(),
            'linkedCrewMemberId' => $this->linked_crew_member_id ?? null,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
