<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Exceptions\RequestProblem;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Request intake by Admin Distribusi (API-SPEC 5.1, CR-0001): create a manual draft, edit it, submit it to
 * `in_review`. No department approval exists. Trust columns (`source`, `entered_by`, `submitted_by`, `completed_by`,
 * `erp_*`) are written here from the authenticated user only, never from input.
 */
class IntakeService
{
    /** Columns copied from the validated body as they are. */
    private const SCALARS = [
        'request_type_id', 'department_id', 'business_ref_type', 'business_ref_no', 'requester_name', 'requester_contact',
        'channel', 'channel_ref', 'needed_by', 'special_requirements', 'description',
        'cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2',
    ];

    public function __construct(
        private readonly RequestService $requests,
        private readonly RequestWarnings $warnings,
    ) {}

    /** The copied columns of the body; a cargo dimension of 0 means "not entered" and is stored empty (CR-0002 FR-001b). */
    private function scalars(array $data): array
    {
        $scalars = Arr::only($data, self::SCALARS);
        foreach (['cargo_weight_kg', 'cargo_volume_m3', 'cargo_area_m2'] as $column) {
            if (array_key_exists($column, $scalars) && (float) $scalars[$column] <= 0) {
                $scalars[$column] = null;
            }
        }

        return $scalars;
    }

    /** @param  array<string, mixed>  $data  validated body */
    public function create(array $data, User $user): DistributionRequest
    {
        $reason = UrgentReason::resolve($data['priority'], $data['urgent_reason'] ?? null);

        return DB::transaction(function () use ($data, $user, $reason) {
            $request = DistributionRequest::create($this->scalars($data) + [
                'code' => $this->requests->nextCode(),
                'status' => RequestStatus::Draft,
                'source' => 'manual',
                'entered_by' => $user->id,
                // Legacy "owner" column: for a manual request it is the Admin who entered it (LocationPolicy reads it).
                'requester_user_id' => $user->id,
                'requested_priority' => $data['priority'],
                'priority' => $data['priority'],
                'urgent_reason' => $reason,
                'is_emergency' => false,
            ]);
            $this->syncItems($request, $data['items'] ?? []);
            $this->syncStops($request, $data['locations'] ?? []);
            $this->warnings->syncWeight($request);

            AuditLogger::record('request.created', $request, null, [
                'code' => $request->code, 'source' => 'manual', 'priority' => $request->priority->value,
            ]);

            return $this->fresh($request);
        });
    }

    /**
     * Partial edit while `draft`, `revision` or `rejected` (API-SPEC 5.1). For an ERP draft any Admin edits and is recorded as
     * `completed_by` with `last_human_edit_at`.
     *
     * @param  array<string, mixed>  $data  validated body
     */
    public function update(DistributionRequest $request, array $data, User $user): DistributionRequest
    {
        return DB::transaction(function () use ($request, $data, $user) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->assertEditable($locked);
            $this->assertFresh($locked, $data['expected_updated_at']);
            $previousStamp = $locked->updated_at->copy();

            $changed = array_keys(Arr::only($data, array_merge(self::SCALARS, ['priority', 'urgent_reason', 'items', 'locations'])));
            $attributes = $this->scalars($data);

            $priority = $data['priority'] ?? $locked->requested_priority->value;
            $reasonInput = array_key_exists('urgent_reason', $data) ? $data['urgent_reason'] : $locked->urgent_reason;
            if (array_key_exists('priority', $data) || array_key_exists('urgent_reason', $data)) {
                $attributes += [
                    'requested_priority' => $priority,
                    'priority' => $priority,
                    'urgent_reason' => UrgentReason::resolve($priority, $reasonInput),
                ];
            }
            if ($locked->source === 'erp') {
                $attributes += ['completed_by' => $user->id, 'last_human_edit_at' => now()];
            }
            $locked->update($attributes);

            if (array_key_exists('items', $data)) {
                $this->syncItems($locked, $data['items']);
            }
            if (array_key_exists('locations', $data)) {
                $this->syncStops($locked, $data['locations']);
            }
            $this->warnings->syncWeight($locked);
            $this->warnings->syncCompletion($locked, $this->missingFields($locked->load(['items', 'locations'])));
            $this->bump($locked, $previousStamp);

            // Field names only: requester name and contact are personal data and stay out of the audit trail.
            AuditLogger::record('request.updated', $locked, null, ['fields' => $changed]);

            return $this->fresh($locked);
        });
    }

    /**
     * `draft`, `revision` or `rejected` to `in_review` (API-SPEC 5.1); records `submitted_by`. Weight missing is a warning
     * only, unless the submitter needs no approval: then the request is validated here and the cargo gate applies.
     */
    public function submit(DistributionRequest $request, User $user): DistributionRequest
    {
        return DB::transaction(function () use ($request, $user) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->assertEditable($locked);
            $locked->load(['items', 'locations']);

            $missing = $this->missingFields($locked);
            if ($missing !== []) {
                throw RequestProblem::incomplete($missing, $locked);
            }
            UrgentReason::resolve($locked->requested_priority->value, $locked->urgent_reason);

            $this->warnings->syncWeight($locked);

            $submission = ['submitted_by' => $user->id, 'submitted_at' => now()];

            return $user->needsRequestApproval()
                ? $this->requests->transition($locked, RequestStatus::InReview, $user, null, null, $submission)
                : $this->requests->approveOnSubmit($locked, $user, $submission);
        });
    }

    /** @return list<string> the fields that block a submit (REQUEST_INCOMPLETE `details[].field`) */
    public function missingFields(DistributionRequest $request): array
    {
        $missing = [];
        foreach (['department_id', 'requester_name'] as $field) {
            if (blank($request->{$field})) {
                $missing[] = $field;
            }
        }
        if ($request->items->isEmpty()) {
            $missing[] = 'items';
        }
        foreach ($request->items->values() as $i => $item) {
            if ($item->qty === null || (float) $item->qty <= 0) {
                $missing[] = "items.{$i}.qty";
            }
            if (blank($item->uom)) {
                $missing[] = "items.{$i}.uom";
            }
        }
        $warehouse = RequestType::warehouseRole($request->requestType?->code);
        if ($request->locations->every(fn ($stop) => $stop->role === $warehouse)) {
            $missing[] = 'locations';
        }
        foreach ($request->locations->values() as $i => $stop) {
            if ($stop->location_id === null && $stop->role !== $warehouse) {
                $missing[] = "locations.{$i}.location_id";
            }
        }

        return $missing;
    }

    /** Edit, submit and attach are possible only while `draft`, `revision` or `rejected`. */
    public function assertEditable(DistributionRequest $request): void
    {
        if (! $request->status->isEditable()) {
            throw RequestProblem::stateInvalid($request->status);
        }
    }

    /**
     * Version token for `expected_updated_at` (T-056 QA F3): `updated_at` has whole-second precision, so a second
     * write inside the same second would keep the token. Every write through intake moves it at least one second
     * forward, which makes a stale token fail. Call on the locked row after the other changes.
     */
    public function bump(DistributionRequest $locked, CarbonInterface $previous, ?User $humanEditor = null): void
    {
        $next = now()->startOfSecond();
        if ($next->lessThanOrEqualTo($previous)) {
            $next = $previous->copy()->startOfSecond()->addSecond();
        }
        $columns = ['updated_at' => $next];
        if ($humanEditor !== null && $locked->source === 'erp') {
            // An edit or an upload on an ERP draft is a completion (SOD-02).
            $columns += ['completed_by' => $humanEditor->id, 'last_human_edit_at' => now()];
        }
        DB::table('distribution_requests')->where('id', $locked->id)->update($columns);
        $locked->refresh();
    }

    private function assertFresh(DistributionRequest $request, string $expected): void
    {
        $expectedAt = Carbon::parse($expected);
        $current = $request->updated_at;
        // Stored with whole-second precision; compare at that precision.
        if (! $current instanceof CarbonInterface || $expectedAt->timestamp !== $current->timestamp) {
            throw RequestProblem::stale();
        }
    }

    /** @param  list<array<string, mixed>>  $items */
    private function syncItems(DistributionRequest $request, array $items): void
    {
        $direction = $request->requestType()->first()?->cargoDirection();
        $request->items()->delete();
        foreach (array_values($items) as $i => $item) {
            $attributes = Arr::only($item, ['description', 'item_code', 'qty', 'uom', 'weight_kg', 'direction', 'asset_tracking_mode', 'cargo_class']);
            $attributes['direction'] ??= $direction; // the request type says which way the goods go
            // Absent or null keeps the column default (`general`, `outbound`, `none`); volume is never read (FR-014).
            $request->items()->create(array_filter($attributes, fn ($v, $k) => $v !== null || ! in_array($k, ['direction', 'asset_tracking_mode', 'cargo_class'], true), ARRAY_FILTER_USE_BOTH) + ['line_no' => $i + 1]);
        }
    }

    /**
     * Stops come from the location master: name, address and coordinates are copied onto the stop as a snapshot so a
     * migration 013 rollback loses nothing; the client cannot supply them. Sequence follows the array order.
     *
     * @param  list<array<string, mixed>>  $stops
     */
    private function syncStops(DistributionRequest $request, array $stops): void
    {
        $locations = Location::query()->whereIn('id', array_column($stops, 'location_id'))->get()->keyBy('id');
        $request->locations()->delete();
        foreach (array_values($stops) as $i => $stop) {
            /** @var Location $location */
            $location = $locations[$stop['location_id']];
            $request->locations()->create([
                'seq' => $i + 1,
                'role' => $stop['role'],
                'location_id' => $location->id,
                'location_name' => $location->name,
                'address' => $location->address,
                'lat' => $location->latitude,
                'lng' => $location->longitude,
                'contact_name' => $stop['contact_name'] ?? null,
                'contact_phone' => $stop['contact_phone'] ?? null,
                'time_window_start' => $stop['time_window_start'] ?? null,
                'time_window_end' => $stop['time_window_end'] ?? null,
            ]);
        }
    }

    private function fresh(DistributionRequest $request): DistributionRequest
    {
        return $request->fresh(['requestType', 'requester.department', 'department', 'items', 'locations', 'attachments', 'approvals.approver', 'validator', 'enteredBy', 'openWarnings']);
    }
}
