<?php

namespace App\Domain\Field\Trips\Http\Controllers;

use App\Domain\Field\Trips\Services\FieldTripQuery;
use App\Support\Errors\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

/** `GET /field/trips`, `GET /field/trips/{id}` (API-SPEC 5.10, T-074): only the caller's own assigned trips. */
class FieldTripController extends Controller
{
    public function __construct(private readonly FieldTripQuery $trips) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['since' => ['nullable', 'string', 'date']]);
        $since = isset($data['since']) ? Carbon::parse($data['since']) : null;

        return response()->json($this->trips->list($request->user(), $since));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $trip = $this->trips->find($request->user(), strtolower($id)) ?? throw ApiProblem::of('TRIP_NOT_FOUND');

        return response()->json([
            'trip' => $this->trips->present($trip, $request->user(), true),
            'checklistTemplate' => $this->trips->checklistTemplate(),
            'serverTime' => now()->toIso8601String(),
        ]);
    }
}
