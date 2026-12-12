<?php

namespace App\Domain\Fleet\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Http\Requests\VehicleRequest;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Domain\Planning\Models\Trip;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Vehicle master data (FR-020, FR-022; API-SPEC §5.4). No delete: vehicles are retired. */
class VehicleController extends Controller
{
    use AuthorizesRequests;

    /** Statuses a person may set; `assigned` is derived from trips by the system. */
    private const SETTABLE_STATUSES = [VehicleStatus::Available, VehicleStatus::Maintenance, VehicleStatus::Downtime, VehicleStatus::Retired];

    public function __construct(private readonly VehicleAvailability $availability) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Vehicle::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:100'], // comma-separated, each checked below
            'ownership' => ['nullable', Rule::enum(VehicleOwnership::class)],
            'type' => ['nullable', 'string', 'max:40'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $statuses = isset($filters['status']) ? explode(',', $filters['status']) : [];
        validator(['status_list' => $statuses], ['status_list.*' => [Rule::enum(VehicleStatus::class)]])->validate();

        $vehicles = Vehicle::query()
            ->when($statuses !== [], fn ($q) => $q->whereIn('status', $statuses))
            ->when(isset($filters['ownership']), fn ($q) => $q->where('ownership', $filters['ownership']))
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->orderBy('plate_no')
            ->orderBy('id')
            ->cursorPaginate($filters['limit'] ?? 50);

        return VehicleResource::collection($vehicles);
    }

    public function store(VehicleRequest $request): JsonResponse
    {
        $vehicle = DB::transaction(function () use ($request) {
            $vehicle = Vehicle::create($request->validated() + ['status' => VehicleStatus::Available]);
            AuditLogger::record('vehicle.created', $vehicle, null, $vehicle->only(['plate_no', 'ownership', 'capacity_weight_kg', 'eligible_cargo']));

            return $vehicle;
        });

        return (new VehicleResource($vehicle->fresh()))->response()->setStatusCode(201);
    }

    public function show(Vehicle $vehicle): VehicleResource
    {
        $this->authorize('view', $vehicle);

        return new VehicleResource($vehicle);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        DB::transaction(function () use ($request, $vehicle) {
            $data = $request->validated();
            $before = $vehicle->only(array_keys($data));
            $vehicle->update($data);
            AuditLogger::record('vehicle.updated', $vehicle, $before, $data);
        });

        return new VehicleResource($vehicle->fresh());
    }

    public function changeStatus(Request $request, Vehicle $vehicle): VehicleResource
    {
        $this->authorize('update', $vehicle);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_map(fn (VehicleStatus $s) => $s->value, self::SETTABLE_STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        // Downtime is a Supervisor decision (SOD-09/10): creating and clearing it have their own permissions.
        if ($data['status'] === VehicleStatus::Downtime->value && $vehicle->status !== VehicleStatus::Downtime) {
            $this->authorize('createDowntime', $vehicle);
        }
        if ($vehicle->status === VehicleStatus::Downtime && $data['status'] !== VehicleStatus::Downtime->value) {
            $this->authorize('clearDowntime', $vehicle);
        }

        DB::transaction(function () use ($vehicle, $data) {
            $before = $vehicle->status->value;
            $vehicle->update(['status' => $data['status']]);
            AuditLogger::record('vehicle.status_changed', $vehicle, ['status' => $before], ['status' => $data['status'], 'note' => $data['note'] ?? null]);
        });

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

        return response()->json(['data' => [
            'vehicleId' => $vehicle->id,
            'date' => $data['date'],
            'shift' => $shift,
            'vehicleStatus' => $vehicle->status->value,
            // Only committed bookings (submitted/active plans) block; drafts are listed as tentative (APR-0007).
            'available' => $this->availability->statusAllowsAssignment($vehicle)
                && $conflicts->filter(fn (Trip $trip) => VehicleAvailability::isCommitted($trip))->isEmpty(),
            'conflicts' => $conflicts->map(fn (Trip $trip) => [
                'tripId' => $trip->id,
                'tripCode' => $trip->code,
                'planCode' => $trip->plan?->code,
                'planStatus' => $trip->plan?->status->value,
                'committed' => VehicleAvailability::isCommitted($trip),
                'shift' => $trip->shift,
                'status' => $trip->status->value,
                'scheduledDepartAt' => $trip->scheduled_depart_at?->toIso8601String(),
            ])->values(),
        ]]);
    }
}
