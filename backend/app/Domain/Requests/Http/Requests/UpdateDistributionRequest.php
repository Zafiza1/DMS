<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use App\Domain\Requests\Http\Requests\Concerns\IntakeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** `PATCH /requests/{id}` (API-SPEC 5.1): partial edit; `expected_updated_at` is required (stale answer 409 CONFLICT). */
class UpdateDistributionRequest extends FormRequest
{
    use IndonesianMessages, IntakeRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active && $user->hasPermission('request:enter');
    }

    public function rules(): array
    {
        return ['expected_updated_at' => ['required', 'string', 'date']] + $this->intakeRules(partial: true);
    }

    public function withValidator(Validator $validator): void
    {
        $this->intakeAfter($validator);
    }
}
