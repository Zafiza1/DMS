<?php

namespace App\Domain\Readiness\Http\Controllers;

use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Readiness\Services\LoadingCheckService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** `PUT /plans/{id}/loading-check` (API-SPEC 5.2, CR-10, SOD-05). Permission first, the separation-of-duties rule inside the service. */
class LoadingCheckController extends Controller
{
    use AuthorizesRequests;

    public function update(Request $request, DistributionPlan $plan, LoadingCheckService $service): JsonResponse
    {
        $this->authorize('recordLoadingCheck', TripLoadingCheck::class);
        $data = $request->validate([
            'trip_id' => ['required', 'uuid', Rule::exists('trips', 'id')],
            'result' => ['required', Rule::in(TripLoadingCheck::RESULTS)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $check = $service->record($plan, $request->user(), $data);

        return response()->json(['data' => [
            'tripId' => $check->trip_id, 'planId' => $check->plan_id, 'result' => $check->result, 'note' => $check->note,
            'checkedBy' => $check->checked_by, 'checkedAt' => $check->checked_at->toIso8601String(),
        ]]);
    }
}
