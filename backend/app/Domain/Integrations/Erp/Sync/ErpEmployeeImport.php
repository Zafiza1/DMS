<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Dto\ErpEmployee;
use App\Domain\MasterData\Models\Employee;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the employee master equal to the ERP for what the ERP holds: name, position, department, site and whether the
 * person still works here, and the phone when the ERP has one. Employee number, email and notes belong to DMS. A
 * department the ERP uses is made when DMS lacks it (owner decision 2026-12-30); a login never is.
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
            'phone' => $erp->phone,
        ], fn (?string $value) => $value !== null) + ['erp_employee_id' => $erp->id, 'name' => mb_substr($erp->name, 0, 120), 'is_active' => $erp->isActive]);
        if (! $employee->isDirty()) {
            return $this->makeCrew($employee, $erp, $actor) ? 'updated' : 'linked';
        }
        $fields = array_keys($employee->getDirty());
        $employee->forceFill(['updated_by' => $actor->id ?? $employee->updated_by])->save();
        AuditLogger::record('erp.employee_synced', $employee, null, ['employee_no' => $employee->employee_no, 'fields' => $fields], $actor?->id);
        $this->makeCrew($employee, $erp, $actor);

        return $status === 'linked' ? 'updated' : $status;
    }

    /**
     * An active employee of a crew department becomes driver or helper once. A driver comes without a licence, so nobody
     * can plan them until the office enters it. An existing crew record is never changed: its role, and whether it is
     * switched off, stay the office's decision.
     */
    private function makeCrew(Employee $employee, ErpEmployee $erp, ?User $actor): bool
    {
        if (! $erp->isActive || $erp->department === null || $employee->crew()->exists()) {
            return false;
        }
        foreach ((array) config('erp.crew_departments') as $role => $departments) {
            if (in_array(self::key($erp->department), array_map(self::key(...), $departments), true)) {
                $crew = CrewMember::create(['employee_id' => $employee->id, 'name' => $employee->name, 'role' => $role, 'phone' => $employee->phone, 'is_active' => true]);
                AuditLogger::record('crew.created', $crew, null, ['name' => $crew->name, 'role' => $role, 'is_active' => true, 'reason' => 'erp_department'], $actor?->id);

                return true;
            }
        }

        return false;
    }

    /** @return Collection<string, string> ids of the departments by name and by code */
    public function departments(): Collection
    {
        $all = Department::query()->orderBy('code')->get();

        return $all->mapWithKeys(fn (Department $d) => [self::key($d->code) => $d->id])->merge($all->mapWithKeys(fn (Department $d) => [self::key($d->name) => $d->id]));
    }

    /**
     * Makes the departments active ERP employees are in and DMS does not have, named as in the ERP.
     *
     * @param  list<ErpEmployee>  $employees
     * @return list<string> the names of the new ones
     */
    public function addDepartments(array $employees, ?User $actor): array
    {
        $known = $this->departments();
        $missing = collect($employees)->filter(fn (ErpEmployee $e) => $e->isActive && $e->department !== null)
            ->map(fn (ErpEmployee $e) => mb_substr((string) preg_replace('/\s+/u', ' ', $e->department), 0, 120))
            ->unique(fn (string $name) => self::key($name))->reject(fn (string $name) => $known->has(self::key($name)))->sort()->values();

        return DB::transaction(function () use ($missing, $actor): array {
            foreach ($missing as $name) {
                $department = Department::create(['code' => $this->freeCode($name), 'name' => $name, 'is_active' => true]);
                AuditLogger::record('erp.department_added', $department, null, ['code' => $department->code, 'name' => $name], $actor?->id);
            }

            return $missing->all();
        });
    }

    private function freeCode(string $name): string
    {
        $base = mb_strtoupper($name);
        for ($code = trim(mb_substr($base, 0, 20)), $n = 2; Department::query()->where('code', $code)->exists(); $n++) {
            $code = trim(mb_substr($base, 0, 19 - strlen((string) $n))).'-'.$n;
        }

        return $code;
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
