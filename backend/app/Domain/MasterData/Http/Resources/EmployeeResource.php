<?php

namespace App\Domain\MasterData\Http\Resources;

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
            'siteCode' => $this->site_code,
            'phone' => $this->phone,
            'email' => $this->email,
            'notes' => $this->notes,
            'isActive' => $this->is_active,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
