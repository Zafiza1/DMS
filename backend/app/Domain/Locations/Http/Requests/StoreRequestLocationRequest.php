<?php

namespace App\Domain\Locations\Http\Requests;

use App\Domain\Locations\Models\Location;
use Illuminate\Support\Facades\Gate;

/**
 * `POST /requests/{id}/locations`: the entering user on their own `draft` or `revision` request.
 * Same body as `POST /locations` except `code`: the server generates it, so a client-sent code is ignored.
 */
class StoreRequestLocationRequest extends LocationFormRequest
{
    public function authorize(): bool
    {
        return Gate::forUser($this->user())->allows('createFromRequest', [Location::class, $this->route('distributionRequest')]);
    }

    public function rules(): array
    {
        // The ERP partner code is a Supervisor/Super Admin mapping; Admin may not set it (and cannot probe it).
        return ['erp_partner_code' => ['prohibited']] + $this->fieldRules(false);
    }
}
