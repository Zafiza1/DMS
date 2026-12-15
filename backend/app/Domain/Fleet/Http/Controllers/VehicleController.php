<?php

namespace App\Domain\Fleet\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\VehicleBlockType;
use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Http\Requests\VehicleRequest;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Domain\Fleet\Vehicles\Exceptions\VehicleProblem;
use App\Domain\Fleet\Vehicles\Http\Resources\VehicleDetailResource;
use App\Domain\Fleet\Vehicles\Services\VehicleBlockService;
use App\Domain\Fleet\Vehicles\Services\VehicleExpiryService;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Vehicle master data (FR-020, FR-022; API-SPEC §5.4). No delete: vehicles are retired. */
class VehicleController extends Controller
{
    use AuthorizesRequests;

    /** Statuses a person may set; `assigned` is derived from trips by the system. */
    private const SETTABLE_STATUSES = [VehicleStatus::Available, VehicleStatus::Maintenance, VehicleStatus::Downtime, VehicleStatus::Retired];

    public function __construct(
        private readonly VehicleAvailability $availability,
        private readonly VehicleBlockService $blocks,
        private readonly VehicleExpiryService $expiry,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Vehicle::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:100'], // comma-separated, each checked below
            'ownership' => ['nullable', Rule::enum(VehicleOwnership::class)],
            'type' => ['nullable', 'string', 'max:40'],
            'readiness' => ['nullable', Rule::in(['ready', 'not_ready', 'blocked'])],
            'depotId' => ['nullable', 'uuid'],
            'documentStatus' => ['nullable', Rule::in([DocumentStatus::EXPIRING, DocumentStatus::EXPIRED])],
            'q' => ['nullable', 'string', 'max:60'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $statuses = isset($filters['status']) ? explode(',', $filters['status']) : [];
        validator(['status_list' => $statuses], ['status_list.*' => [Rule::enum(VehicleStatus::class)]])->validate();

        $today = now()->toDateString();
        $expiryColumns = array_column(array_values(VehicleResource::DOCUMENTS), 1);
        $hasExpired = fn ($q) => $q->where(fn ($w) => collect($expiryColumns)->each(fn ($c) => $w->orWhere($c, '<', $today)));
        $notBlocked = fn ($q) => $q->where('status', '!=', VehicleStatus::Retired->value)->whereDoesntHave('blocks', fn ($b) => $b->active());
        $isBlocked = fn ($q) => $q->where(fn ($w) => $w->where('status', VehicleStatus::Retired->value)->orWhereHas('blocks', fn ($b) => $b->active()));

        $vehicles = Vehicle::query()
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->when(isset($filters['ownership']), fn ($q) => $q->where('ownership', $filters['ownership']))
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(isset($filters['depotId']), fn ($q) => $q->where('home_depot_id', $filters['depotId']))
            ->when(($filters['documentStatus'] ?? null) === DocumentStatus::EXPIRED, $hasExpired)
            ->when(($filters['documentStatus'] ?? null) === DocumentStatus::EXPIRING, function ($q) use ($expiryColumns, $today) {
                $to = now()->addDays(DocumentStatus::windowDays())->toDateString();
                $q->where(fn ($w) => collect($expiryColumns)->each(fn ($c) => $w->orWhere(fn ($x) => $x->where($c, '>=', $today)->where($c, '<=', $to))));
            })
            ->when(($filters['readiness'] ?? null) === 'blocked', $isBlocked)
            ->when(($filters['readiness'] ?? null) === 'ready', fn ($q) => $notBlocked($q)->where(fn ($w) => collect($expiryColumns)->each(fn ($c) => $w->where(fn ($x) => $x->whereNull($c)->orWhere($c, '>=', $today)))))
            ->when(($filters['readiness'] ?? null) === 'not_ready', fn ($q) => $notBlocked($q)->where($hasExpired))
            ->when(isset($filters['q']), function ($q) use ($filters) {
                $term = '%'.mb_strtolower(str_replace(['%', '_', chr(92)], '', $filters['q'])).'%';
                $q->where(fn ($w) => $w->whereRaw('lower(plate_no) like ?', [$term])->orWhereRaw('lower(brand) like ?', [$term])->orWhereRaw('lower(model) like ?', [$term]));
            })
            ->orderBy('plate_no')
            ->orderBy('id')
            ->cursorPaginate($filters['limit'] ?? 50);

        return VehicleResource::collection($vehicles);
    }

    public function store(VehicleRequest $request): JsonResponse
    {
        $vehicle = DB::transaction(function () use ($request) {
            $vehicle = Vehicle::create($request->validated() + ['status' => VehicleStatus::Available, 'updated_by' => $request->user()->id]);
            AuditLogger::record('vehicle.created', $vehicle, null, $vehicle->only(['plate_no', 'ownership', 'capacity_weight_kg', 'eligible_cargo']));

            return $vehicle;
        });

        return (new VehicleDetailResource($vehicle->fresh()))->response()->setStatusCode(201);
    }

    public function show(Vehicle $vehicle): VehicleDetailResource
    {
        $this->authorize('view', $vehicle);

        return new VehicleDetailResource($vehicle->load('attachments'));
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        DB::transaction(function () use ($request, $vehicle) {
            $data = $request->validated();
            $before = $vehicle->only(array_keys($data));
            $expiry = $this->expiry->changes($vehicle, $data);
            $vehicle->update($data + ['updated_by' => $request->user()->id]);
            AuditLogger::record('vehicle.updated', $vehicle, $before, $data);
            $this->expiry->record($vehicle->fresh(), $expiry);
        });

        return new VehicleDetailResource($vehicle->fresh()->load('attachments'));
    }

    public function changeStatus(Request $request, Vehicle $vehicle): VehicleResource
    {
        $this->authorize('update', $vehicle);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (VehicleStatus $s) => $s->value, self::SETTABLE_STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $target = VehicleStatus::from($data['status']);
        $from = isset($data['from']) ? Carbon::parse($data['from']) : null;
        $to = isset($data['to']) ? Carbon::parse($data['to']) : null;
        if ($to !== null && $to->lte($from ?? now())) {
            throw ValidationException::withMessages(['to' => 'to must be after from.']);
        }

        $hasDowntime = $vehicle->status === VehicleStatus::Downtime || $this->blocks->activeDowntime($vehicle)->exists();
        // Downtime is a Supervisor decision (SOD-09/10): creating and clearing it have their own permissions.
        if ($target === VehicleStatus::Downtime) {
            $this->authorize('createDowntime', $vehicle);
            if ($hasDowntime && $this->blocks->activeDowntime($vehicle)->exists()) {
                throw VehicleProblem::downtimeActive();
            }
        } elseif ($hasDowntime) {
            $this->authorize('clearDowntime', $vehicle);
            // Maintenance on top of an active downtime would leave status and blocks out of sync: clear downtime first.
            if ($target === VehicleStatus::Maintenance && $this->blocks->activeDowntime($vehicle)->exists()) {
                throw VehicleProblem::downtimeActive();
            }
        }

        DB::transaction(function () use ($request, $vehicle, $data, $target, $from, $to) {
            $before = $vehicle->status->value;
            $note = $data['note'] ?? null;
            match ($target) {
                VehicleStatus::Downtime => $this->blocks->create($vehicle, VehicleBlockType::Downtime, $from, $to, $note ?: 'Downtime', $request->user()),
                VehicleStatus::Maintenance => $this->blocks->create($vehicle, VehicleBlockType::Maintenance, $from, $to, $note ?: 'Maintenance', $request->user()),
                VehicleStatus::Available => $this->blocks->makeAvailable($vehicle, $request->user(), $note),
                default => null,
            };
            if (in_array($target, [VehicleStatus::Available, VehicleStatus::Retired], true)) {
                $vehicle->update(['status' => $target, 'updated_by' => $request->user()->id]);
            }
            AuditLogger::record('vehicle.status_changed', $vehicle, ['status' => $before], ['status' => $data['status'], 'note' => $note]);
        });

        return new VehicleResource($vehicle->fresh());
    }

    /** `POST /vehicles/{id}/downtime/clear`: Supervisor only, note >= 10 characters, Manager notified (SOD-09). */
    public function clearDowntime(Request $request, Vehicle $vehicle): VehicleResource
    {
        $this->authorize('clearDowntime', $vehicle);
        $note = $request->input('note');
        $this->blocks->clearDowntime($vehicle, is_string($note) ? $note : null, $request->user());

        return new VehicleResource($vehicle->fresh());
    }

    /** Availability for planning; rules live in VehicleAvailability (shared with T-025/T-026). */
    public function availability(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'shift' => ['nullable', 'string', 'max:20'],
        ]);
        $shift = $data['shift'] ?? null;
        $conflicts = $this->availability->conflicts($vehicle, $data['date'], $shift);
        // SEC-04 (D-S7-9): viewers who do not build plans never see other plans' trip and plan codes.
        $redact = ! $request->user()->can('create', DistributionPlan::class);

        return response()->json(['data' => [
            'vehicleId' => $vehicle->id,
            'date' => $data['date'],
            'shift' => $shift,
            'vehicleStatus' => $vehicle->status->value,
            // Only committed bookings (submitted/active plans) block; drafts are listed as tentative (APR-0007).
            'available' => $this->availability->statusAllowsAssignment($vehicle, $data['date'])
                && $conflicts->filter(fn (Trip $trip) => VehicleAvailability::isCommitted($trip))->isEmpty(),
            'conflicts' => $conflicts->map(fn (Trip $trip) => [
                'tripId' => $redact ? null : $trip->id,
                'tripCode' => $redact ? null : $trip->code,
                'planCode' => $redact ? null : $trip->plan?->code,
                'planStatus' => $trip->plan?->status->value,
                'committed' => VehicleAvailability::isCommitted($trip),
                'shift' => $trip->shift,
                'status' => $trip->status->value,
                'scheduledDepartAt' => $trip->scheduled_depart_at?->toIso8601String(),
            ])->values(),
        ]]);
    }
}
