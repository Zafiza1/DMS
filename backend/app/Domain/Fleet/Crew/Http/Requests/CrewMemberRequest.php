<?php

namespace App\Domain\Fleet\Crew\Http\Requests;

use App\Domain\Fleet\Crew\Support\LicenseClass;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use App\Support\Language\Language;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Create (POST) or update (PATCH) a driver/helper record; deactivate instead of deleting. */
class CrewMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $crew = $this->crewMember();

        return $crew !== null
            ? (bool) $this->user()?->can('update', $crew)
            : (bool) $this->user()?->can('create', CrewMember::class);
    }

    public function rules(): array
    {
        $required = $this->crewMember() !== null ? 'sometimes' : 'required';

        return [
            // Internal crew may be linked to one login (field app). Only an active user holding the same field
            // role as the record (driver ↔ driver, helper ↔ helper) may be linked, so the link can never grant
            // field visibility to an office role.
            'user_id' => [
                'nullable', 'uuid',
                Rule::unique('crew_members', 'user_id')->ignore($this->crewMember()),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = User::find($value);
                    $role = $this->input('role', $this->crewMember()?->role?->value);
                    if ($user === null || ! $user->is_active || ! in_array($role, Role::FIELD, true) || ! $user->hasRole($role)) {
                        $fail(Language::pick('Akun yang dihubungkan harus pengguna aktif dengan peran lapangan yang sama (sopir atau kernet) dengan data ini.', 'The linked login must be an active user with the same field role (driver or helper) as this record.'));
                    }
                },
            ],
            // Makes an existing employee a driver or helper; the name is then the employee's.
            'employee_id' => $this->crewMember() !== null ? ['prohibited'] : ['nullable', 'uuid', Rule::exists('employees', 'id')->where('is_active', true), Rule::unique('crew_members', 'employee_id')],
            'name' => [$this->crewMember() !== null ? 'sometimes' : 'required_without:employee_id', 'string', 'max:120'],
            // `crew` is retired for new records (CR-0001); legacy rows keep it until a Supervisor reclassifies them.
            'role' => [$required, Rule::in([CrewRole::Driver->value, CrewRole::Helper->value])],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:40'],
            'license_class' => ['nullable', 'string', Rule::in(LicenseClass::ALL)],
            'license_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'id_number' => ['nullable', 'string', 'regex:/^\d{16}$/'], // KTP (NIK): 16 digits
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** A driver needs SIM number and class (new, or when a PATCH makes someone a driver); a helper needs no licence. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $crew = $this->crewMember();
                $employee = $crew?->employee;
                if ($employee?->erp_employee_id !== null && $this->has('name') && $this->input('name') !== $employee->name) {
                    $validator->errors()->add('name', 'Nama diatur oleh ERP. Ubah di ERP.');
                }
                if ($employee?->is_active === false && $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', Language::pick('Karyawan ini nonaktif. Aktifkan dulu data karyawannya.', 'This employee is inactive. Activate the employee first.'));
                }
                $role = $this->input('role', $crew?->role?->value);
                // Only a write that touches role or licence fields re-checks them (a bare deactivation of a legacy driver passes).
                if ($role !== CrewRole::Driver->value || ! $this->hasAny(['role', 'license_no', 'license_class'])) {
                    return;
                }
                foreach (['license_no', 'license_class'] as $field) {
                    $value = $this->has($field) ? $this->input($field) : $crew?->{$field};
                    if (blank($value)) {
                        $validator->errors()->add($field, $field === 'license_no' ? Language::pick('Sopir wajib punya nomor SIM.', 'A driver needs a licence number.') : Language::pick('Sopir wajib punya golongan SIM.', 'A driver needs a licence class.'));
                    }
                }
            },
        ];
    }

    private function crewMember(): ?CrewMember
    {
        $crew = $this->route('crewMember');

        return $crew instanceof CrewMember ? $crew : null;
    }
}
