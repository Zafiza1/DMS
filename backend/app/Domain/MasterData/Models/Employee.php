<?php

namespace App\Domain\MasterData\Models;

use App\Domain\Fleet\Crew\Services\CrewEmployeeLink;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Department;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Master employee (karyawan). Drivers and helpers are employees too; `crew_members` holds their licence, login and leave.
 * Separate from `users` (logins).
 * Deactivate, never delete. `created_by` and `updated_by` are set by MasterRecordService, never from input.
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['employee_no', 'name', 'department_id', 'position', 'site_code', 'phone', 'email', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updated(fn (Employee $employee) => $employee->wasChanged(['name', 'is_active']) ? CrewEmployeeLink::follow($employee) : null);
    }

    public function crew(): HasOne
    {
        return $this->hasOne(CrewMember::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    protected static function newFactory(): EmployeeFactory
    {
        return EmployeeFactory::new();
    }
}
