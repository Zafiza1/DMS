<?php

namespace App\Domain\Requests\Http\Requests;

use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\RequestType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->is_active
            && ($user->hasRole(Role::REQUESTER) || $user->hasAnyRole([Role::APPROVER, Role::PLANNER, Role::ADMIN, Role::MANAGER]));
    }

    public function rules(): array
    {
        return [
            'request_type_id' => ['required', 'uuid', Rule::exists('request_types', 'id')->where('is_active', true)],
            'business_ref_type' => ['nullable', 'string', 'max:20'],
            'business_ref_no' => ['nullable', 'string', 'max:60', 'required_with:business_ref_type'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'is_emergency' => ['sometimes', 'boolean'],
            'emergency_reason' => ['nullable', 'string', 'max:1000', 'required_if_accepted:is_emergency'],
            'needed_by' => ['nullable', 'date'],
            'special_requirements' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.direction' => ['required', Rule::in(['outbound', 'inbound', 'transfer', 'service'])],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.uom' => ['nullable', 'string', 'max:20'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_m3' => ['nullable', 'numeric', 'min:0'],
            'items.*.asset_tracking_mode' => ['nullable', Rule::in(['none', 'qty', 'serial'])],
            'items.*.cargo_class' => ['nullable', Rule::in(CargoClass::values())],
            'locations' => ['required', 'array', 'min:2'],
            'locations.*.seq' => ['required', 'integer', 'min:1'],
            'locations.*.role' => ['required', Rule::in(['pickup', 'delivery', 'service_point', 'return'])],
            'locations.*.location_name' => ['required', 'string', 'max:200'],
            'locations.*.address' => ['nullable', 'string', 'max:1000'],
            'locations.*.contact_name' => ['nullable', 'string', 'max:120'],
            'locations.*.contact_phone' => ['nullable', 'string', 'max:30'],
            'locations.*.time_window_start' => ['nullable', 'date_format:H:i'],
            'locations.*.time_window_end' => ['nullable', 'date_format:H:i', 'after:locations.*.time_window_start'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $type = RequestType::find($this->input('request_type_id'));

            if ($type?->requires_business_ref && blank($this->input('business_ref_no'))) {
                $validator->errors()->add('business_ref_no', 'Business reference is required for this request type.');
            }

            $seqs = collect($this->input('locations', []))->pluck('seq');
            if ($seqs->duplicates()->isNotEmpty()) {
                $validator->errors()->add('locations', 'Location sequence numbers must be unique.');
            }
        });
    }
}
