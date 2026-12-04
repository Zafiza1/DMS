<?php

namespace App\Domain\Fleet\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Http\Requests\VehicleRequest;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\TripStatus;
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

    /** Trips in these statuses no longer occupy the vehicle. */
    private const INACTIVE_TRIP_STATUSES = [TripStatus::Cancelled, TripStatus::Closed];

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Vehicle::class);

        $vehicles = Vehicle::query()
            ->when($request->filled('status'), fn ($q) => $q->whereIn('status', explode(',', $request->string('status')->toString())))
            ->when($request->filled('ownership'), fn ($q) => $q->where('ownership', $request->string('ownership')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->orderBy('plate_no')
            ->orderBy('id')
            ->cursorPaginate(min((int) $request->integer('limit', 50), 100));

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

        DB::transaction(function () use ($vehicle, $data) {
            $before = $vehicle->status->value;
            $vehicle->update(['status' => $data['status']]);
            AuditLogger::record('vehicle.status_changed', $vehicle, ['status' => $before], ['status' => $data['status'], 'note' => $data['note'] ?? null]);
        });

        return new VehicleResource($vehicle->fresh());
    }

    /**
     * Availability for planning: the vehicle's own status plus trips already holding it on that
     * date (and shift, when given). A trip without a shift blocks the whole day.
     */
    public function availability(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('view', $vehicle);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'shift' => ['nullable', 'string', 'max:20'],
        ]);
        $shift = $data['shift'] ?? null;

        $conflicts = Trip::query()
            ->with('plan:id,code')
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', $data['date'])
            ->whereNotIn('status', array_map(fn (TripStatus $s) => $s->value, self::INACTIVE_TRIP_STATUSES))
            ->when($shift !== null, fn ($q) => $q->where(fn ($w) => $w->where('shift', $shift)->orWhereNull('shift')))
            ->orderBy('scheduled_depart_at')
            ->get();

        $statusAllows = in_array($vehicle->status, [VehicleStatus::Available, VehicleStatus::Assigned], true);

        return response()->json(['data' => [
            'vehicleId' => $vehicle->id,
            'date' => $data['date'],
            'shift' => $shift,
            'vehicleStatus' => $vehicle->status->value,
            'available' => $statusAllows && $conflicts->isEmpty(),
            'conflicts' => $conflicts->map(fn (Trip $trip) => [
                'tripId' => $trip->id,
                'tripCode' => $trip->code,
                'planCode' => $trip->plan?->code,
                'shift' => $trip->shift,
                'status' => $trip->status->value,
                'scheduledDepartAt' => $trip->scheduled_depart_at?->toIso8601String(),
            ])->values(),
        ]]);
    }
}
