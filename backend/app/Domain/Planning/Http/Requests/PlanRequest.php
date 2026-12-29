<?php

namespace App\Domain\Planning\Http\Requests;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\StopRole;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Support\Language\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Draft plan document for POST /plans and PATCH /plans/{id} (T-026, FR-012/015/016).
 *
 * Structural input errors are rejected here (422). Planning constraints — capacity, cargo safety,
 * double booking, quantity totals — are not: a draft may be saved with violations, which the
 * constraint engine reports (APR-0005 D-02). Status, version, codes and actors are never accepted.
 */
class PlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plan = $this->plan();

        return $plan !== null
            ? (bool) $this->user()?->can('update', $plan)
            : (bool) $this->user()?->can('create', DistributionPlan::class);
    }

    public function rules(): array
    {
        return [
            // Optimistic concurrency for PATCH: the plan's updatedAt as last read (409 when stale).
            'expected_updated_at' => [$this->plan() !== null ? 'required' : 'prohibited', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'shipments' => ['required', 'array', 'min:1', 'max:200'],
            'shipments.*.key' => ['required', 'string', 'max:40', 'distinct'],
            'shipments.*.distribution_request_id' => ['required', 'uuid'],
            'shipments.*.planned_qty' => ['required', 'array', 'min:1', 'max:100'],
            // SEC-06: jsonb lines carry exactly these keys; anything else is refused, never stored.
            'shipments.*.planned_qty.*' => ['array:request_item_id,qty'],
            'shipments.*.planned_qty.*.request_item_id' => ['required', 'uuid'],
            'shipments.*.planned_qty.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999999'],

            'trips' => ['present', 'array', 'max:100'],
            // An existing trip code as key keeps that code on re-save (stable codes for the UI).
            'trips.*.key' => ['nullable', 'string', 'max:40', 'distinct'],
            'trips.*.vehicle_id' => ['nullable', 'uuid', Rule::exists('vehicles', 'id')],
            'trips.*.trip_date' => ['required', 'date_format:Y-m-d'],
            'trips.*.shift' => ['nullable', 'string', 'max:20'],
            'trips.*.scheduled_depart_at' => ['nullable', 'date'],
            'trips.*.planned_arrival_at' => ['nullable', 'date', 'after_or_equal:trips.*.scheduled_depart_at'],
            'trips.*.planned_return_at' => ['nullable', 'date', 'after_or_equal:trips.*.planned_arrival_at', 'after_or_equal:trips.*.scheduled_depart_at'],
            // Loading point of the WMS: warehouse, dock code and time (before departure).
            'trips.*.loading_location_id' => ['nullable', 'uuid', Rule::exists('locations', 'id')->where('type', 'warehouse')->where('is_active', true)],
            'trips.*.loading_point' => ['nullable', 'string', 'max:60'],
            'trips.*.loading_notes' => ['nullable', 'string', 'max:2000'],
            'trips.*.loading_at' => ['nullable', 'date', 'before_or_equal:trips.*.scheduled_depart_at'],
            'trips.*.crew' => ['present', 'array', 'max:10'],
            // Uniqueness per trip is checked in after(): `distinct` on a nested wildcard spans all trips,
            // which would refuse one driver on two trips — a constraint finding (D-02), not a format error.
            'trips.*.crew.*' => ['array:crew_member_id,role'],
            'trips.*.crew.*.crew_member_id' => ['required', 'uuid', Rule::exists('crew_members', 'id')],
            'trips.*.crew.*.role' => ['required', Rule::enum(CrewRole::class)],
            'trips.*.shipment_keys' => ['present', 'array', 'max:200'],
            'trips.*.shipment_keys.*' => ['string'],
            'trips.*.stops' => ['present', 'array', 'max:50'],
            'trips.*.stops.*' => ['array:role,label,request_location_id,planned_arrival_at'],
            'trips.*.stops.*.role' => ['required', Rule::enum(StopRole::class)],
            'trips.*.stops.*.label' => ['required', 'string', 'max:200'],
            'trips.*.stops.*.request_location_id' => ['nullable', 'uuid'],
            'trips.*.stops.*.planned_arrival_at' => ['nullable', 'date'],
        ];
    }

    /** Cross-field rules that need the database: requests, their lines and locations. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $shipments = collect($this->input('shipments'));
                $requests = DistributionRequest::query()
                    ->with(['items:id,distribution_request_id', 'locations:id,distribution_request_id'])
                    ->whereIn('id', $shipments->pluck('distribution_request_id')->unique())
                    ->get()->keyBy('id');

                $this->checkRequests($validator, $shipments, $requests);
                $this->checkLines($validator, $shipments, $requests);
                $this->checkTrips($validator, $shipments, $requests);
            },
        ];
    }

    /** @param  Collection<string, DistributionRequest>  $requests */
    private function checkRequests(Validator $validator, Collection $shipments, Collection $requests): void
    {
        foreach ($shipments as $i => $shipment) {
            $request = $requests->get($shipment['distribution_request_id']);
            if ($request === null) {
                $validator->errors()->add("shipments.{$i}.distribution_request_id", Language::pick('Permintaan tidak dikenal.', 'Unknown distribution request.'));

                continue;
            }
            if ($request->status !== RequestStatus::Validated) {
                $validator->errors()->add("shipments.{$i}.distribution_request_id",
                    Language::pick("Permintaan {$request->code} berstatus ".Language::term($request->status->value).'; hanya permintaan yang sudah divalidasi yang dapat direncanakan.', "Request {$request->code} is ".Language::term($request->status->value).'; only validated requests can be planned.'));
            }
        }

        // A request belongs to at most one plan that is still in play.
        $taken = Shipment::query()
            ->with('plan:id,code')
            ->whereIn('distribution_request_id', $requests->keys())
            ->whereHas('plan', fn ($q) => $q->whereIn('status', [PlanStatus::Draft, PlanStatus::PendingApproval, PlanStatus::Active])
                ->when($this->plan(), fn ($q, $plan) => $q->whereKeyNot($plan->id)))
            ->get()
            ->keyBy('distribution_request_id');

        foreach ($shipments as $i => $shipment) {
            if ($other = $taken->get($shipment['distribution_request_id'])) {
                $validator->errors()->add("shipments.{$i}.distribution_request_id",
                    Language::pick("Permintaan {$requests[$shipment['distribution_request_id']]->code} sudah ada di rencana {$other->plan->code}.", "Request {$requests[$shipment['distribution_request_id']]->code} is already in plan {$other->plan->code}."));
            }
        }
    }

    /** @param  Collection<string, DistributionRequest>  $requests */
    private function checkLines(Validator $validator, Collection $shipments, Collection $requests): void
    {
        foreach ($shipments as $i => $shipment) {
            $itemIds = $requests->get($shipment['distribution_request_id'])?->items->pluck('id')->all() ?? [];
            $seen = [];

            foreach ($shipment['planned_qty'] as $j => $line) {
                $itemId = $line['request_item_id'];
                if (! in_array($itemId, $itemIds, true)) {
                    $validator->errors()->add("shipments.{$i}.planned_qty.{$j}.request_item_id", Language::pick('Baris ini bukan milik permintaan kiriman tersebut.', 'This line does not belong to the shipment\'s request.'));
                } elseif (isset($seen[$itemId])) {
                    $validator->errors()->add("shipments.{$i}.planned_qty.{$j}.request_item_id", Language::pick('Setiap baris permintaan hanya boleh sekali per kiriman.', 'Each request line may appear once per shipment.'));
                }
                $seen[$itemId] = true;
            }
        }
    }

    /** @param  Collection<string, DistributionRequest>  $requests */
    private function checkTrips(Validator $validator, Collection $shipments, Collection $requests): void
    {
        $keys = $shipments->pluck('key')->all();
        $locationIds = $requests->flatMap(fn (DistributionRequest $r) => $r->locations->pluck('id'))->all();

        foreach ($this->input('trips', []) as $t => $trip) {
            $seenKeys = [];
            foreach ($trip['shipment_keys'] as $k => $key) {
                if (! in_array($key, $keys, true)) {
                    $validator->errors()->add("trips.{$t}.shipment_keys.{$k}", Language::pick('Kiriman pada perjalanan ini tidak dikenal.', 'Unknown shipment on this trip.'));
                } elseif (isset($seenKeys[$key])) {
                    $validator->errors()->add("trips.{$t}.shipment_keys.{$k}", Language::pick('Ada kiriman yang tercantum dua kali di perjalanan ini.', 'A shipment is listed twice on this trip.'));
                }
                $seenKeys[$key] = true;
            }
            $seenCrew = [];
            foreach ($trip['crew'] as $c => $member) {
                if (isset($seenCrew[$member['crew_member_id']])) {
                    $validator->errors()->add("trips.{$t}.crew.{$c}.crew_member_id", Language::pick('Ada anggota kru yang tercantum dua kali di perjalanan ini.', 'A crew member is listed twice on this trip.'));
                }
                $seenCrew[$member['crew_member_id']] = true;
            }
            foreach ($trip['stops'] as $s => $stop) {
                $locationId = $stop['request_location_id'] ?? null;
                if ($locationId !== null && ! in_array($locationId, $locationIds, true)) {
                    $validator->errors()->add("trips.{$t}.stops.{$s}.request_location_id", Language::pick('Lokasi titik harus milik permintaan di rencana ini.', 'The stop location must belong to a request in this plan.'));
                }
            }
        }
    }

    private function plan(): ?DistributionPlan
    {
        $plan = $this->route('plan');

        return $plan instanceof DistributionPlan ? $plan : null;
    }
}
