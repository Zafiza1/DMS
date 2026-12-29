<?php

namespace App\Domain\Requests\Http\Requests\Concerns;

use App\Domain\Locations\Rules\SelectableLocation;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Models\RequestType;
use App\Support\Language\Language;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Field rules shared by create and edit of a request (API-SPEC 5.1). Strict types: every scalar is typed
 * (`string`, `numeric`) so an array or object in a field is a 422, never a 500 (ST-91). Keys not listed are ignored
 * because the controllers read `validated()` only; trust columns (`source`, `entered_by`, `erp_*`, ...) cannot arrive.
 * Cargo dimensions (CR-0002): `cargo_weight_kg`, `cargo_volume_m3`, `cargo_area_m2` are optional while drafting and 0 is stored as empty;
 * all three are required to validate (RequestService). Line volume (`items.*.volume_m3`) is still not read.
 */
trait IntakeRules
{
    public const CHANNELS = ['memo', 'email', 'whatsapp', 'phone', 'other'];

    /** @return array<string, list<mixed>> */
    protected function intakeRules(bool $partial): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'request_type_id' => [$req, 'string', 'uuid', Rule::exists('request_types', 'id')->where('is_active', true)],
            'business_ref_type' => ['sometimes', 'nullable', 'string', 'max:20'],
            'business_ref_no' => ['sometimes', 'nullable', 'string', 'max:60', 'required_with:business_ref_type'],
            'department_id' => [$req, 'string', 'uuid', Rule::exists('departments', 'id')],
            'requester_name' => [$req, 'string', 'max:120'],
            'requester_contact' => ['sometimes', 'nullable', 'string', 'max:120'],
            // No longer asked on the form (owner decision 2026-12-23); still accepted from API clients.
            'channel' => ['sometimes', 'nullable', 'string', Rule::in(self::CHANNELS)],
            'channel_ref' => ['sometimes', 'nullable', 'string', 'max:120'],
            'priority' => [$req, 'string', Rule::in(array_column(RequestPriority::cases(), 'value'))],
            // Presence and length are checked by the intake service so the answer carries URGENT_REASON_* codes.
            'urgent_reason' => ['sometimes', 'nullable', 'string'],
            'needed_by' => ['sometimes', 'nullable', 'date'],
            'special_requirements' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'cargo_weight_kg' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
            'cargo_volume_m3' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999999'],
            'cargo_area_m2' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999'],
            'items' => ['sometimes', 'array', 'max:100'],
            'items.*' => ['array'],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.item_code' => ['sometimes', 'nullable', 'string', 'max:100'],
            'items.*.qty' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.uom' => ['sometimes', 'nullable', 'string', 'max:20'],
            'items.*.weight_kg' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999'],
            'items.*.direction' => ['sometimes', 'nullable', 'string', Rule::in(['outbound', 'inbound', 'transfer', 'service'])],
            'items.*.asset_tracking_mode' => ['sometimes', 'nullable', 'string', Rule::in(['none', 'qty', 'serial'])],
            'items.*.cargo_class' => ['sometimes', 'nullable', 'string', Rule::in(CargoClass::values())],
            'locations' => ['sometimes', 'array', 'max:30'],
            'locations.*' => ['array'],
            'locations.*.location_id' => ['required', new SelectableLocation],
            'locations.*.role' => ['required', 'string', Rule::in(['pickup', 'delivery', 'service_point', 'return'])],
            'locations.*.contact_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'locations.*.contact_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'locations.*.time_window_start' => ['sometimes', 'nullable', 'date_format:H:i'],
            'locations.*.time_window_end' => ['sometimes', 'nullable', 'date_format:H:i', 'after:locations.*.time_window_start'],
        ];
    }

    protected function intakeAfter(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $typeId = $this->input('request_type_id');
            if (is_string($typeId) && ($type = RequestType::find($typeId)) && $type->requires_business_ref && blank($this->input('business_ref_no', $this->route('distributionRequest')?->business_ref_no))) {
                $validator->errors()->add('business_ref_no', Language::pick('Nomor referensi dokumen wajib diisi untuk jenis permintaan ini.', 'The document reference number is required for this request type.'));
            }
        });
    }
}
