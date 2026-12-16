<?php

namespace App\Domain\Planning\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /plans/{id}/allocations (API-SPEC 5.2, FR-016a/c): cylinder unit moves, either `moves[]` or the idempotent
 * target form `{request_item_id, trip_key, target_qty}`. Quantities are only required to be present here; the
 * whole-number rule is the service's, so a bad count answers CYLINDER_MOVE_INVALID rather than a generic 422.
 */
class AllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plan = $this->route('plan');

        return $plan !== null && (bool) $this->user()?->can('update', $plan);
    }

    public function rules(): array
    {
        return [
            'expected_updated_at' => ['required', 'date'],

            'moves' => ['required_without:target_qty', 'prohibits:target_qty', 'array', 'min:1', 'max:100'],
            'moves.*.request_item_id' => ['required', 'uuid'],
            'moves.*.from_trip_key' => ['nullable', 'string', 'max:40'],
            'moves.*.to_trip_key' => ['required', 'string', 'max:40'],
            'moves.*.qty' => ['present'],
            // Known serials may be sent for display (FR-016b); no per-unit rows are stored.
            'moves.*.units' => ['nullable', 'array', 'max:200'],
            'moves.*.units.*.serial' => ['nullable', 'string', 'max:80'],

            'target_qty' => ['required_without:moves', 'prohibits:moves'],
            'request_item_id' => ['required_with:target_qty', 'uuid'],
            'trip_key' => ['required_with:target_qty', 'string', 'max:40'],
        ];
    }
}
