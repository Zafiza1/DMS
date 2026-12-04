<?php

namespace App\Domain\Fleet\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Crew phone and licence number are confidential PII (SECURITY-PLAN §3/§6): only roles that
 * maintain fleet data (fleet coordinator, admin) see them and the login link. Planning roles
 * and auditors get what assignment needs: name, role, active state, whether a login exists.
 */
class CrewMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $maintainer = (bool) $request->user()?->can('update', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => $this->role->value,
            'isActive' => $this->is_active,
            'hasLogin' => $this->user_id !== null,
            'phone' => $this->when($maintainer, $this->phone),
            'licenseNo' => $this->when($maintainer, $this->license_no),
            'userId' => $this->when($maintainer, $this->user_id),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
