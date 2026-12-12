<?php

namespace App\Domain\Locations\Http\Controllers;

use App\Domain\Locations\Http\Requests\StoreRequestLocationRequest;
use App\Domain\Locations\Http\Resources\LocationResource;
use App\Domain\Locations\Services\LocationService;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/** `POST /requests/{id}/locations` (API-SPEC 5.4a, S5 review L1): the only way Admin Distribusi adds a location. */
class RequestLocationController extends Controller
{
    public function __construct(private readonly LocationService $locations) {}

    public function store(StoreRequestLocationRequest $request, DistributionRequest $distributionRequest): JsonResponse
    {
        $location = $this->locations->createFromRequest($request->validated(), $request->user(), $distributionRequest, $request->confirmsDuplicate());

        return (new LocationResource($location))->response()->setStatusCode(201);
    }
}
