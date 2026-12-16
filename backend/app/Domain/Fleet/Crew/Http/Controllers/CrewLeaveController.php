<?php

namespace App\Domain\Fleet\Crew\Http\Controllers;

use App\Domain\Fleet\Crew\Http\Requests\CrewLeaveRequest;
use App\Domain\Fleet\Crew\Http\Resources\CrewLeaveResource;
use App\Domain\Fleet\Crew\Services\CrewLeaveService;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** Leave periods of a crew member (FR-021). Dates for all four web roles, the reason only for `fleet:pii-view`. */
class CrewLeaveController extends Controller
{
    use AuthorizesRequests;

    public function index(CrewMember $crewMember): AnonymousResourceCollection
    {
        $this->authorize('view', $crewMember);

        return CrewLeaveResource::collection($crewMember->leaves()->orderByDesc('from_date')->orderBy('id')->limit(200)->get());
    }

    public function store(CrewLeaveRequest $request, CrewMember $crewMember, CrewLeaveService $service): JsonResponse
    {
        $data = $request->validated();
        $leave = $service->create($request->user(), $crewMember, $data['from'], $data['to'], $data['reason'] ?? null);

        return (new CrewLeaveResource($leave->fresh()))->response()->setStatusCode(201);
    }

    public function destroy(CrewMember $crewMember, string $leave, CrewLeaveService $service): Response
    {
        $this->authorize('update', $crewMember);
        $row = $crewMember->leaves()->whereKey($leave)->firstOrFail(); // another member's leave id answers 404

        $service->delete($crewMember, $row);

        return response()->noContent();
    }
}
