<?php

namespace App\Domain\Fleet\Http\Requests;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create (POST) or update (PATCH) a driver/helper/crew record; deactivate instead of deleting. */
class CrewMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $crew = $this->route('crewMember');

        return $crew instanceof CrewMember
            ? (bool) $this->user()?->can('update', $crew)
            : (bool) $this->user()?->can('create', CrewMember::class);
    }

    public function rules(): array
    {
        $required = $this->route('crewMember') instanceof CrewMember ? 'sometimes' : 'required';

        return [
            // Internal crew may be linked to one login (driver app, Phase 4); external crew have none (D-07).
            'user_id' => ['nullable', 'uuid', Rule::exists('users', 'id'), Rule::unique('crew_members', 'user_id')->ignore($this->route('crewMember'))],
            'name' => [$required, 'string', 'max:120'],
            'role' => [$required, Rule::enum(CrewRole::class)],
            'phone' => ['nullable', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:40', Rule::requiredIf(fn () => $this->input('role') === CrewRole::Driver->value && $required === 'required')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
