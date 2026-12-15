<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Requests\Http\Requests\Concerns\IndonesianMessages;
use Illuminate\Foundation\Http\FormRequest;

/** `POST /requests/{id}/cancel` body: a reason is required (API-SPEC 5.1). Who may cancel is the policy's decision. */
class CancelDistributionRequest extends FormRequest
{
    use IndonesianMessages;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:1000']];
    }
}
