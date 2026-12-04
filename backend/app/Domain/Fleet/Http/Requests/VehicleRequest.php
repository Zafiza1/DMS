<?php

namespace App\Domain\Fleet\Http\Requests;

use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Requests\Enums\CargoClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create (POST) or update (PATCH) a vehicle. Status is changed only through the status endpoint. */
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
            'capacity_dims' => ['nullable', 'array:length_m,width_m,height_m'],
            'capacity_dims.*' => ['numeric', 'gt:0', 'max:100'],
            'equipment' => ['nullable', 'array', 'max:20'],
            'equipment.*' => ['string', 'max:40', 'distinct'],
            // Hard-constraint input (FR-013): only known cargo classes, at least one.
            'eligible_cargo' => [$required, 'array', 'min:1'],
            'eligible_cargo.*' => [Rule::enum(CargoClass::class), 'distinct'],
        ];
    }
}
