<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Routing\RouteMatrix;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Road distances and driving times for the planning canvas. `source: estimate` tells the client to use its own estimate. */
class RouteMatrixController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(Request $request, RouteMatrix $matrix): JsonResponse
    {
        $this->authorize('create', DistributionPlan::class);
        $data = $request->validate([
            'points' => ['required', 'array', 'list', 'min:2', 'max:25'],
            'points.*' => ['required', 'array:lat,lng'],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $result = $matrix->between($data['points']);

        return response()->json(['data' => [
            'source' => $result === null ? 'estimate' : 'openrouteservice',
            'km' => $result['km'] ?? null,
            'minutes' => $result['minutes'] ?? null,
        ]]);
    }
}
