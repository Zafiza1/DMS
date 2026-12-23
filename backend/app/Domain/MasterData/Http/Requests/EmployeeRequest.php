<?php

namespace App\Domain\MasterData\Http\Requests;

use App\Domain\MasterData\Models\Employee;
use Illuminate\Validation\Rule;

class EmployeeRequest extends MasterRecordRequest
{
    protected function modelClass(): string
    {
        return Employee::class;
    }

    protected function parameter(): string
    {
        return 'employee';
    }

    protected function identifier(): string
    {
        return 'employee_no';
    }

    protected function fields(string $required): array
    {
        return [
            'name' => [$required, 'string', 'max:120'],
            'department_id' => ['nullable', 'string', 'uuid', Rule::exists('departments', 'id')],
            'position' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
