<?php

namespace App\Domain\Planning\Http\Requests;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Planning\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /trips/{trip}/assign (API-SPEC §5.5): vehicle, crew, schedule and stop order; every section is optional. */
class AssignTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip');

        return $trip instanceof Trip && (bool) $this->user()?->can('assign', $trip);
    }

    public function rules(): array
    {
        return [
            'expected_updated_at' => ['nullable', 'date'],
            'vehicle_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('vehicles', 'id')],
            'trip_date' => ['sometimes', 'date_format:Y-m-d'],
            'shift' => ['sometimes', 'nullable', 'string', 'max:20'],
            'scheduled_depart_at' => ['sometimes', 'nullable', 'date'],
            'planned_arrival_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:scheduled_depart_at'],
            'planned_return_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:planned_arrival_at', 'after_or_equal:scheduled_depart_at'],
            'crew' => ['sometimes', 'array', 'max:10'],
            'crew.*.crew_member_id' => ['required', 'uuid', 'distinct', Rule::exists('crew_members', 'id')],
            'crew.*.role' => ['required', Rule::enum(CrewRole::class)],
            'stop_order' => ['sometimes', 'array', 'max:50'],
            'stop_order.*' => ['uuid', 'distinct'],
        ];
    }
}
