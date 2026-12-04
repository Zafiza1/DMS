<?php

namespace App\Domain\Fleet\Http\Requests;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Create (POST) or update (PATCH) a driver/helper/crew record; deactivate instead of deleting. */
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
            // Internal crew may be linked to one login (driver app, Phase 4). Only an active user holding
            // the driver role may be linked, so the link can never grant driver visibility to another role.
            'user_id' => [
                'nullable', 'uuid',
                Rule::unique('crew_members', 'user_id')->ignore($this->crewMember()),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $user = User::find($value);
                    if ($user === null || ! $user->is_active || ! $user->hasRole(Role::DRIVER)) {
                        $fail('The linked login must be an active user with the driver role.');
                    }
                },
            ],
            'name' => [$required, 'string', 'max:120'],
            'role' => [$required, Rule::enum(CrewRole::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:40'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** A driver always needs a licence number — on create and when a PATCH makes someone a driver. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $crew = $this->crewMember();
                $role = $this->input('role', $crew?->role?->value);
                $licence = $this->has('license_no') ? $this->input('license_no') : $crew?->license_no;

                if ($role === CrewRole::Driver->value && blank($licence)) {
                    $validator->errors()->add('license_no', 'A driver needs a licence number.');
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
