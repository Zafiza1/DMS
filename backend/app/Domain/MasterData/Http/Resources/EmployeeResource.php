<?php

namespace App\Domain\MasterData\Http\Resources;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Integrations\Erp\Sync\ErpMasterSync;
use App\Domain\MasterData\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employeeNo' => $this->employee_no,
            'name' => $this->name,
            'departmentId' => $this->department_id,
            'department' => $this->department?->name,
            'position' => $this->position,
            'erpEmployeeId' => $this->erp_employee_id,
            // Crew data follows the fleet right, as in the crew list; KTP and SIM numbers are never here.
            'crew' => $this->when((bool) $request->user()?->can('viewAny', CrewMember::class), fn () => $this->crew === null ? null : [
                'id' => $this->crew->id,
                'role' => $this->crew->role->value,
                'isActive' => $this->crew->is_active,
                'licenseMissing' => $this->crew->lacksLicense(),
                'licenseStatus' => DocumentStatus::of($this->crew->license_expires_on)['status'],
            ]),
            'siteCode' => $this->site_code,
            'siteName' => ErpMasterSync::siteName($this->site_code),
            'phone' => $this->phone,
            'email' => $this->email,
            'notes' => $this->notes,
            'isActive' => $this->is_active,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
