<?php

namespace App\Domain\Fleet\Crew\Http\Resources;

use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Crew list item (SECURITY-PLAN 6.1/6.2, PC-03). Everyone with `fleet:view` gets name, role, active state, login
 * state and the SIM expiry chip. `fleet:manage` adds login id, SIM class and expiry date. Phone needs `fleet:pii-view`.
 * KTP and SIM numbers are NEVER in a list, not even masked; see `CrewMemberDetailResource`.
 */
class CrewMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $maintainer = (bool) $user?->can('update', $this->resource);
        $pii = (bool) $user?->can('viewPii', $this->resource);

        return [
            'id' => $this->id,
            'employeeId' => $this->employee_id,
            'name' => $this->name,
            'role' => $this->role->value,
            'isActive' => $this->is_active,
            'hasLogin' => $this->user_id !== null,
            'licenseStatus' => DocumentStatus::of($this->license_expires_on)['status'],
            'licenseMissing' => $this->resource->lacksLicense(),
            'licenseClass' => $this->when($maintainer, $this->license_class),
            'licenseExpiresOn' => $this->when($maintainer, $this->license_expires_on?->toDateString()),
            'phone' => $this->when($pii, $this->phone),
            'userId' => $this->when($maintainer, $this->user_id),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
