<?php

namespace App\Domain\Fleet\Http\Requests;

use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Requests\Enums\CargoClass;
use App\Support\Language\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Create (POST) or update (PATCH) a vehicle. Status is changed only through the status endpoint.
 * The PostgreSQL-only CHECKs of migration 011 (year, odometer, contract dates) are validated here so both engines agree.
 */
class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');

        return $vehicle instanceof Vehicle
            ? (bool) $this->user()?->can('update', $vehicle)
            : (bool) $this->user()?->can('create', Vehicle::class);
    }

    public function rules(): array
    {
        $creating = ! $this->route('vehicle') instanceof Vehicle;
        $required = $creating ? 'required' : 'sometimes';

        return [
            'plate_no' => [$required, 'string', 'max:15', Rule::unique('vehicles', 'plate_no')->ignore($this->route('vehicle'))],
            'type' => [$required, 'string', 'max:40'],
            'ownership' => [$required, Rule::enum(VehicleOwnership::class)],
            'capacity_weight_kg' => [$required, 'numeric', 'gt:0', 'max:99999999'],
            'capacity_volume_m3' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'capacity_deck_area_m2' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'capacity_dims' => ['nullable', 'array:length_m,width_m,height_m'],
            'capacity_dims.*' => ['numeric', 'gt:0', 'max:100'],
            'equipment' => ['nullable', 'array', 'max:20'],
            'equipment.*' => ['string', 'max:40', 'distinct'],
            // Hard-constraint input (FR-013): only known cargo classes, at least one.
            'eligible_cargo' => [$required, 'array', 'min:1'],
            'eligible_cargo.*' => [Rule::enum(CargoClass::class), 'distinct'],

            // CR-0001 detail (FR-020).
            'brand' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:60'],
            'year' => ['nullable', 'integer', 'between:1980,2100'],
            'colour' => ['nullable', 'string', 'max:30'],
            'chassis_no' => ['nullable', 'string', 'max:40'],
            'engine_no' => ['nullable', 'string', 'max:40'],
            'stnk_no' => ['nullable', 'string', 'max:60'],
            'kir_no' => ['nullable', 'string', 'max:60'],
            'insurance_policy_no' => ['nullable', 'string', 'max:60'],
            'stnk_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'kir_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'insurance_expires_on' => ['nullable', 'date_format:Y-m-d'],
            'tax_due_on' => ['nullable', 'date_format:Y-m-d'],
            'fuel_type' => ['nullable', 'string', 'max:20'],
            'km_per_liter' => ['nullable', 'numeric', 'gt:0', 'max:100'],
            'odometer_km' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'odometer_read_on' => ['nullable', 'date_format:Y-m-d'],
            'required_license_class' => ['nullable', 'string', 'max:10'],
            // Depot must be an active warehouse location (application rule; the FK only proves it exists).
            'home_depot_id' => ['nullable', 'uuid', Rule::exists('locations', 'id')->where(fn ($q) => $q->where('type', 'warehouse')->where('is_active', true))],
            'gps_device_id' => ['nullable', 'string', 'max:60'],
            'vendor_name' => ['nullable', 'string', 'max:120'],
            'contract_no' => ['nullable', 'string', 'max:60'],
            'contract_from' => ['nullable', 'date_format:Y-m-d'],
            'contract_to' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** Cross-field rules: contract order (also against stored values on PATCH) and contract dates for rental/vendor. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $vehicle = $this->route('vehicle');
            $stored = $vehicle instanceof Vehicle ? $vehicle : null;
            $value = fn (string $key) => $this->has($key) ? $this->input($key) : $stored?->{$key};
            $ownership = $this->has('ownership') ? $this->input('ownership') : $stored?->ownership?->value;
            $from = $value('contract_from');
            $to = $value('contract_to');
            $from = $from === null ? null : Carbon::parse($from)->startOfDay();
            $to = $to === null ? null : Carbon::parse($to)->startOfDay();

            if ($from !== null && $to !== null && $to->lt($from)) {
                $validator->errors()->add('contract_to', Language::pick('Akhir kontrak tidak boleh sebelum awal kontrak.', 'The contract cannot end before it starts.'));
            }
            $becomesLeased = $ownership !== null && $ownership !== VehicleOwnership::Own->value && ($stored === null || $this->has('ownership'));
            if ($becomesLeased) {
                foreach (['contract_from', 'contract_to'] as $key) {
                    if ($value($key) === null) {
                        $validator->errors()->add($key, Language::pick($key === 'contract_from' ? 'Awal kontrak wajib diisi untuk kendaraan sewa dan vendor.' : 'Akhir kontrak wajib diisi untuk kendaraan sewa dan vendor.', $key === 'contract_from' ? 'The contract start is required for rental and vendor vehicles.' : 'The contract end is required for rental and vendor vehicles.'));
                    }
                }
            }
        }];
    }
}
