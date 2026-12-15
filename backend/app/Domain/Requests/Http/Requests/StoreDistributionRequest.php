<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use App\Domain\Requests\Http\Requests\Concerns\IntakeRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** `POST /requests` (API-SPEC 5.1, FR-001/003/004): a manual request is entered by Admin Distribusi as a draft. */
class StoreDistributionRequest extends FormRequest
{
    use IndonesianMessages, IntakeRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active && $user->hasPermission('request:enter');
    }

    public function rules(): array
    {
        return $this->intakeRules(partial: false);
    }

    public function withValidator(Validator $validator): void
    {
        $this->intakeAfter($validator);
    }
}
