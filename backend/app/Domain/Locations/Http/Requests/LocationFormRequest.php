<?php

namespace App\Domain\Locations\Http\Requests;

use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Services\LocationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Field rules shared by the three write endpoints (API-SPEC 5.4a). Length caps follow migration 010. */
abstract class LocationFormRequest extends FormRequest
{
    /** @return array<string, mixed> */
    protected function fieldRules(bool $partial): array
    {
        $required = $partial ? 'sometimes' : 'required';
        $latitude = ['nullable', 'numeric', 'between:-90,90']; // range CHECKs exist on PostgreSQL only (T-039 QA)
        $longitude = ['nullable', 'numeric', 'between:-180,180'];

        return [
            'name' => [$required, 'string', 'max:200'],
            'type' => [$required, Rule::enum(LocationType::class)],
            'address' => [$required, 'string', 'max:1000'],
            'city' => [$required, 'string', 'max:80'],
            'region' => [$required, 'string', 'max:80'],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'time_window_start' => ['nullable', 'date_format:H:i'],
            'time_window_end' => ['nullable', 'date_format:H:i'],
            'access_notes' => ['nullable', 'string', 'max:2000'],
            'erp_partner_code' => ['nullable', 'string', 'max:60', Rule::unique('locations', 'erp_partner_code')->ignore($this->route('location'))],
            'confirm_duplicate' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    protected function codeRules(): array
    {
        return [
            'code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9._-]*$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    foreach (LocationService::RESERVED_PREFIXES as $prefix) {
                        if (str_starts_with((string) $value, $prefix)) {
                            $fail('Awalan kode '.$prefix.' dicadangkan sistem.');
                        }
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Codes are identifiers: stored upper-case, so LOC-1 and loc-1 cannot both exist.
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
        foreach (['latitude', 'longitude', 'contact_name', 'contact_phone', 'access_notes', 'erp_partner_code', 'time_window_start', 'time_window_end'] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }

    public function confirmsDuplicate(): bool
    {
        return $this->boolean('confirm_duplicate');
    }
}
