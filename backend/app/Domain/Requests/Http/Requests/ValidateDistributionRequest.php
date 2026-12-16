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
            // Supervisor correction of the cargo dimensions at validation (CR-0002); audited with before and after.
            'cargo_weight_kg' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'cargo_volume_m3' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:999999999'],
            'cargo_area_m2' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'note' => ['required_unless:decision,validate', 'nullable', 'string', 'max:1000'],
        ];
    }
}
