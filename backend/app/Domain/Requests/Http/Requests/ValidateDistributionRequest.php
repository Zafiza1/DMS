<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** `POST /requests/{id}/validate` body (API-SPEC 5.1, FR-007). Permission and separation of duties are checked by the service. */
class ValidateDistributionRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active && $user->hasPermission('request:validate');
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['validate', 'reject', 'revision'])],
            'priority' => ['required_if:decision,validate', 'nullable', 'string', Rule::in(array_column(RequestPriority::cases(), 'value'))],
            'urgent_reason' => ['sometimes', 'nullable', 'string'],
            'note' => ['required_unless:decision,validate', 'nullable', 'string', 'max:1000'],
        ];
    }
}
