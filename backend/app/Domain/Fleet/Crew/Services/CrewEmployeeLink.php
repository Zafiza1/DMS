<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Integrations\Erp\Sync\ErpEmployeeImport;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Shared\Services\CodeSequence;

/** Every driver and helper is an employee: this makes and keeps that link. */
class CrewEmployeeLink
{
    public function __construct(private readonly CodeSequence $codes) {}

    /** Links crew without an employee to the one free employee of the same name, or makes that employee. */
    public function ensure(CrewMember $crew, ?string $actorId = null): void
    {
        if ($crew->employee_id !== null) {
            return;
        }
        $key = ErpEmployeeImport::key($crew->name);
        $same = Employee::query()->where('is_active', true)->get(['id', 'name'])->filter(fn (Employee $e) => ErpEmployeeImport::key($e->name) === $key);
        $employee = $same->count() === 1 && ! CrewMember::query()->where('employee_id', $same->first()->id)->exists() ? $same->first() : null;
        if ($employee === null) {
            $employee = new Employee([
                'employee_no' => $this->freeNumber(),
                'name' => $crew->name,
                'position' => $crew->role === CrewRole::Driver ? 'Sopir' : 'Helper',
                'is_active' => $crew->is_active ?? true,
            ]);
            $employee->forceFill(['created_by' => $actorId, 'updated_by' => $actorId])->save();
            AuditLogger::record('employee.created', $employee, null, ['employee_no' => $employee->employee_no, 'name' => $employee->name, 'reason' => 'crew']);
        }
        $crew->forceFill(['employee_id' => $employee->id])->save();
    }

    public function freeNumber(): string
    {
        do {
            $number = $this->codes->next('KRY');
        } while (Employee::query()->where('employee_no', $number)->exists());

        return $number;
    }

    /** The crew record follows its employee: same name, and nobody who left the company can be put on a trip. */
    public static function follow(Employee $employee): void
    {
        $crew = CrewMember::query()->where('employee_id', $employee->id)->first();
        if ($crew === null) {
            return;
        }
        $crew->name = $employee->name;
        if (! $employee->is_active) {
            $crew->is_active = false;
        }
        $changed = array_intersect_key($crew->getOriginal(), $crew->getDirty());
        if ($changed === []) {
            return;
        }
        $crew->save();
        AuditLogger::record('crew.updated', $crew, $changed, $crew->only(array_keys($changed)) + ['reason' => 'employee']);
    }
}
