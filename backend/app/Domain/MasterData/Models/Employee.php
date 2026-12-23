<?php

namespace App\Domain\MasterData\Models;

use App\Domain\Identity\Models\Department;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master employee (karyawan). Separate from `users` (logins) and `crew_members` (drivers and helpers with their licences).
 * Deactivate, never delete. `created_by` and `updated_by` are set by MasterRecordService, never from input.
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['employee_no', 'name', 'department_id', 'position', 'phone', 'email', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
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
