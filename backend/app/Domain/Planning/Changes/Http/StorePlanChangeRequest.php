<?php

namespace App\Domain\Planning\Changes\Http;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Planning\Enums\PlanChangeKind;
use App\Domain\Planning\Enums\StopRole;
use App\Domain\Planning\Models\DistributionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /plans/{id}/changes (T-028, FR-017). Shape only: whether each reference belongs to the plan,
 * and which fields the kind allows, is checked by PlanChangeApplier against the locked plan.
 * Status, source, actors and versions are never accepted from input.
 */
class StorePlanChangeRequest extends FormRequest
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function authorize(): bool
    {
        $plan = $this->route('plan');

        return $plan instanceof DistributionPlan && (bool) $this->user()?->can('requestChange', $plan);
    }

    public function rules(): array
    {
        $qty = fn (string $p) => [
            "{$p}.planned_qty" => ['required', 'array', 'min:1', 'max:100'],
            // SEC-06: each line carries exactly these keys; anything else is refused, never stored.
            "{$p}.planned_qty.*" => ['array:request_item_id,qty'],
            "{$p}.planned_qty.*.request_item_id" => ['required', 'uuid'],
            "{$p}.planned_qty.*.qty" => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];
        $schedule = fn (string $p, bool $new) => [
            "{$p}.vehicle_id" => [$new ? 'nullable' : 'sometimes', 'uuid', Rule::exists('vehicles', 'id')],
            "{$p}.trip_date" => [$new ? 'required' : 'sometimes', 'date_format:Y-m-d'],
            "{$p}.shift" => ['sometimes', 'nullable', 'string', 'max:20'],
            "{$p}.scheduled_depart_at" => ['sometimes', 'nullable', 'date'],
            "{$p}.planned_arrival_at" => ['sometimes', 'nullable', 'date'],
            "{$p}.planned_return_at" => ['sometimes', 'nullable', 'date'],
            "{$p}.crew" => [$new ? 'present' : 'sometimes', 'array', 'max:10'],
            "{$p}.crew.*" => ['array:crew_member_id,role'],
            "{$p}.crew.*.crew_member_id" => ['required', 'uuid', Rule::exists('crew_members', 'id')],
            "{$p}.crew.*.role" => ['required', Rule::enum(CrewRole::class)],
            "{$p}.stops" => [$new ? 'present' : 'sometimes', 'array', 'max:50'],
            "{$p}.stops.*" => ['array:role,label,request_location_id,planned_arrival_at'],
            "{$p}.stops.*.role" => ['required', Rule::enum(StopRole::class)],
            "{$p}.stops.*.label" => ['required', 'string', 'max:200'],
            "{$p}.stops.*.request_location_id" => ['nullable', 'uuid'],
            "{$p}.stops.*.planned_arrival_at" => ['nullable', 'date'],
            "{$p}.shipments" => [$new ? 'required' : 'sometimes', 'array', 'min:1', 'max:100'],
            "{$p}.shipments.*" => ['string', 'max:40', 'distinct'],
        ];

        return [
            'kind' => ['required', Rule::enum(PlanChangeKind::class)],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
            // The plan version the change was prepared against (409 when the plan moved on).
            'base_version' => ['required', 'integer', 'min:1'],
            'acknowledge_warnings' => ['sometimes', 'boolean'],

            'shipments' => ['sometimes', 'array', 'max:100'],
            'shipments.*.shipment_id' => ['required', 'uuid', 'distinct'],
            ...$qty('shipments.*'),

            'new_shipments' => ['sometimes', 'array', 'max:50'],
            'new_shipments.*.key' => ['required', 'string', 'max:40', 'distinct', 'not_regex:'.self::UUID_PATTERN],
            'new_shipments.*.distribution_request_id' => ['required', 'uuid'],
            ...$qty('new_shipments.*'),

            'trips' => ['sometimes', 'array', 'max:50'],
            'trips.*.trip_id' => ['required', 'uuid', 'distinct'],
            'trips.*.cancel' => ['sometimes', 'accepted'],
            ...$schedule('trips.*', false),

            'new_trips' => ['sometimes', 'array', 'max:20'],
            ...$schedule('new_trips.*', true),
        ];
    }

    /**
     * The proposal sections exactly as validated (unknown fields dropped).
     *
     * @return array<string, mixed>
     */
    public function proposal(): array
    {
        return array_intersect_key($this->validated(), array_flip(['shipments', 'new_shipments', 'trips', 'new_trips']));
    }
}
