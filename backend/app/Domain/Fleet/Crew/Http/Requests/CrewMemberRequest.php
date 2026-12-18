<?php

namespace App\Domain\Fleet\Crew\Http\Requests;

use App\Domain\Fleet\Crew\Support\LicenseClass;
use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Models\User;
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
                        $fail('The linked login must be an active user with the same field role (driver or helper) as this record.');
                    }
                },
            ],
            'name' => [$required, 'string', 'max:120'],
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
                $role = $this->input('role', $crew?->role?->value);
                // Only a write that touches role or licence fields re-checks them (a bare deactivation of a legacy driver passes).
                if ($role !== CrewRole::Driver->value || ! $this->hasAny(['role', 'license_no', 'license_class'])) {
                    return;
                }
                foreach (['license_no', 'license_class'] as $field) {
                    $value = $this->has($field) ? $this->input($field) : $crew?->{$field};
                    if (blank($value)) {
                        $validator->errors()->add($field, $field === 'license_no' ? 'A driver needs a licence number.' : 'A driver needs a SIM class.');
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
