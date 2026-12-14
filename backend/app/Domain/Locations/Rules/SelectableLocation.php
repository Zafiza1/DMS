<?php

namespace App\Domain\Locations\Rules;

use App\Domain\Locations\Models\Location;
use App\Support\Errors\ErrorCatalogue;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * A stop may only pick an existing, active location (API-SPEC 4a: 422 `LOCATION_INACTIVE`, "Lokasi {code} tidak aktif").
 * Request intake (T-056) attaches this rule to `locations.*.location_id`; the failure message starts with the code
 * so the error renderer (T-058) can map it to `details[].issue`.
 */
class SelectableLocation implements ValidationRule
{
    public const INACTIVE = 'LOCATION_INACTIVE';

    public const UNKNOWN = 'LOCATION_NOT_FOUND';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Str::isUuid($value)) {
            $fail(self::UNKNOWN.': '.ErrorCatalogue::message('LOCATION_NOT_FOUND'));

            return;
        }
        $location = Location::query()->whereKey($value)->first(['id', 'code', 'is_active']);
        if ($location === null) {
            $fail(self::UNKNOWN.': '.ErrorCatalogue::message('LOCATION_NOT_FOUND'));
        } elseif (! $location->is_active) {
            $fail(self::INACTIVE.': '.ErrorCatalogue::message('LOCATION_INACTIVE', ['code' => $location->code]));
        }
    }
}
