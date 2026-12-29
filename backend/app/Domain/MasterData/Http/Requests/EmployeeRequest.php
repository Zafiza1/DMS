<?php

namespace App\Domain\MasterData\Http\Requests;

use App\Domain\MasterData\Models\Employee;
use App\Support\Language\Language;
use Illuminate\Validation\Rule;

class EmployeeRequest extends MasterRecordRequest
{
    protected function modelClass(): string
    {
        return Employee::class;
    }

    public function rules(): array
    {
        $rules = parent::rules();
        if ($this->record() === null) {
            // The ERP has no employee number, so the form does not ask for one: DMS numbers the employee itself.
            $rules['employee_no'][0] = 'nullable';
        } elseif ($this->record()->erp_employee_id !== null) {
            // The ERP decides these; a change here would be undone by the next pull.
            $rules['name'] = $rules['is_active'] = ['prohibited'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return parent::messages() + ['name.prohibited' => Language::pick('Diatur oleh ERP. Ubah di ERP.', 'Managed by the ERP. Change it there.'), 'is_active.prohibited' => Language::pick('Diatur oleh ERP. Ubah di ERP.', 'Managed by the ERP. Change it there.')];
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
            'site_code' => ['nullable', 'string', 'max:60'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
