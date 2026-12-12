<?php

namespace App\Domain\Locations\Http\Requests;

use Illuminate\Support\Facades\Gate;

/** `PATCH /locations/{id}`: Supervisor and Super Admin. The code, source and provenance never change. */
class UpdateLocationRequest extends LocationFormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('update', $this->route('location'));
    }

    public function rules(): array
    {
        return $this->fieldRules(true) + [
            'is_active' => ['sometimes', 'boolean'],
            'code' => ['prohibited'],
        ];
    }
}
