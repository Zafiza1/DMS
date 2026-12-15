<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Planning\Http\Requests\AssignTripRequest;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Services\TripService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Trip assign and cancel (T-063, API-SPEC §5.5). Actors come from the session. */
class TripController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly TripService $trips) {}

    public function assign(AssignTripRequest $request, Trip $trip): JsonResponse
    {
        return $this->respond($this->trips->assign($trip, $request->user(), $request->validated()));
    }

    public function cancel(Request $request, Trip $trip): JsonResponse
    {
        $this->authorize('cancel', $trip);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']]);

        return $this->respond($this->trips->cancel($trip, $request->user(), $data['note']));
    }

    private function respond(Trip $trip): JsonResponse
    {
        $trip->load(['plan:id,code,status,updated_at', 'crew', 'stops']);

        return response()->json(['data' => [
            'id' => $trip->id,
            'code' => $trip->code,
            'status' => $trip->status->value,
            'planId' => $trip->plan_id,
            'planStatus' => $trip->plan->status->value,
            'planUpdatedAt' => $trip->plan->updated_at->toIso8601String(),
            'vehicleId' => $trip->vehicle_id,
            'tripDate' => $trip->trip_date->toDateString(),
            'shift' => $trip->shift,
            'scheduledDepartAt' => $trip->scheduled_depart_at?->toIso8601String(),
            'crew' => $trip->crew->map(fn ($c) => ['crewMemberId' => $c->crew_member_id, 'role' => $c->role->value])->values(),
            'stops' => $trip->stops->map(fn ($s) => ['id' => $s->id, 'seq' => $s->seq, 'role' => $s->role->value, 'label' => $s->label])->values(),
        ]]);
    }
}
