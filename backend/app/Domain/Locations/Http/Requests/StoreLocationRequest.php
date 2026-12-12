<?php

namespace App\Domain\Locations\Http\Requests;

use App\Domain\Locations\Exceptions\LocationProblem;
use App\Domain\Locations\Models\Location;
use Illuminate\Support\Facades\Gate;

/** `POST /locations`: Supervisor and Super Admin. Admin Distribusi gets 403 LOCATION_CREATE_RESTRICTED (API-SPEC 5.4a). */
class StoreLocationRequest extends LocationFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (Gate::forUser($user)->allows('create', Location::class)) {
            return true;
        }
        if ($user !== null && $user->is_active && $user->hasPermission('request:enter')) {
            throw LocationProblem::createRestricted();
        }

        return false; // generic 403
    }

    public function rules(): array
    {
        return $this->codeRules() + $this->fieldRules(false);
    }
}
