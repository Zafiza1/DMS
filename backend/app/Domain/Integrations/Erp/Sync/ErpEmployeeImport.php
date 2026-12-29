<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Dto\ErpEmployee;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Keeps the employee master equal to the ERP for what the ERP holds: name, position, department, site and whether the
 * person still works here. Employee number, phone, email and notes belong to DMS. Never makes a login or a department.
 */
class ErpEmployeeImport
{
    /**
     * @param  Collection<string, string>  $departments  department ids by `departments()` key
     * @param  bool  $nameIsUnique  no other ERP employee has this name, so a DMS employee of that name is the same person
     * @return string linked (nothing to do), updated, match, new or inactive
     */
    public function link(ErpEmployee $erp, ?User $actor, Collection $departments, bool $nameIsUnique): string
    {
        $employee = Employee::query()->where('erp_employee_id', $erp->id)->first();
        $status = $employee !== null ? 'linked' : 'match';
        if ($employee === null && $nameIsUnique) {
            $same = Employee::query()->whereNull('erp_employee_id')->get()->filter(fn (Employee $e) => self::key($e->name) === self::key($erp->name));
            $employee = $same->count() === 1 ? $same->first() : null;
        }
        if ($employee === null) {
            if (! $erp->isActive) {
                return 'inactive';
            }
            $status = 'new';
            $employee = (new Employee(['employee_no' => $this->freeNumber($erp->id)]))->forceFill(['created_by' => $actor?->id]);
        }

        $department = $erp->department === null ? null : $departments->get(self::key($erp->department));
        $employee->forceFill(array_filter([
            'position' => $erp->position === null ? null : mb_substr($erp->position, 0, 80),
            'department_id' => $department,
            'site_code' => $erp->siteCode,
        ], fn (?string $value) => $value !== null) + ['erp_employee_id' => $erp->id, 'name' => mb_substr($erp->name, 0, 120), 'is_active' => $erp->isActive]);
        if (! $employee->isDirty()) {
            return 'linked';
        }
        $fields = array_keys($employee->getDirty());
        $employee->forceFill(['updated_by' => $actor->id ?? $employee->updated_by])->save();
        AuditLogger::record('erp.employee_synced', $employee, null, ['employee_no' => $employee->employee_no, 'fields' => $fields], $actor?->id);

        return $status === 'linked' ? 'updated' : $status;
    }

    /** @return Collection<string, string> ids of the departments by name and by code */
    public function departments(): Collection
    {
        $all = Department::query()->orderBy('code')->get();

        return $all->mapWithKeys(fn (Department $d) => [self::key($d->code) => $d->id])->merge($all->mapWithKeys(fn (Department $d) => [self::key($d->name) => $d->id]));
    }

    public static function key(string $text): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $text)));
    }

    private function freeNumber(int $id): string
    {
        for ($number = "ERP-{$id}", $n = 2; Employee::query()->where('employee_no', $number)->exists(); $n++) {
            $number = "ERP-{$id}-{$n}";
        }

        return $number;
    }
}
