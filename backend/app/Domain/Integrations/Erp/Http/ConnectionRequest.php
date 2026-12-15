<?php

namespace App\Domain\Integrations\Erp\Http;

use App\Domain\Integrations\Models\ErpConnection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** `PUT /integrations/erp/connection` (API-SPEC 5.8). Authorisation is the policy; the URL rules live in `ErpUrlPolicy`. */
class ConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage', ErpConnection::class) === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:255'],
            'auth_type' => ['required', Rule::in(ErpConnection::AUTH_TYPES)],
            'secret' => ['nullable', 'string', 'min:8', 'max:4096'],
            'is_active' => ['required', 'boolean'],
            'interval_minutes' => ['required', 'integer', 'min:'.ErpConnection::MIN_INTERVAL_MINUTES, 'max:1440'],
        ];
    }
}
