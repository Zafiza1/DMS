<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Http\Requests\PlanRequest;
use App\Domain\Planning\Http\Resources\PlanResource;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Services\PlanBuilder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Plan Builder API (T-026; API-SPEC §5.2): list, detail, create and edit drafts. Lifecycle actions are T-027. */
class PlanController extends Controller
{
    use AuthorizesRequests;

    private const DETAIL_RELATIONS = [
        'creator:id,name',
        'shipments.request:id,code',
        'trips.vehicle', 'trips.crew.member:id,name', 'trips.jobs.shipment.request:id,code', 'trips.stops',
    ];

    public function __construct(
        private readonly PlanBuilder $builder,
        private readonly PlanConstraintChecker $checker,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DistributionPlan::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(PlanStatus::class)],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $plans = DistributionPlan::query()
            ->with('creator:id,name')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($filters['limit'] ?? 20);

        return PlanResource::collection($plans);
    }

    public function show(DistributionPlan $plan): PlanResource
    {
        $this->authorize('view', $plan);

        return $this->detail($plan);
    }

    public function store(PlanRequest $request): JsonResponse
    {
        $plan = $this->builder->create($request->validated(), $request->user());

        return $this->detail($plan)->response()->setStatusCode(201);
    }

    public function update(PlanRequest $request, DistributionPlan $plan): PlanResource
    {
        return $this->detail($this->builder->update($plan, $request->validated()));
    }

    /** Detail with the constraint summary so the Plan Builder can show violations live (D-02). */
    private function detail(DistributionPlan $plan): PlanResource
    {
        $summary = $this->checker->summary($plan->fresh());

        return (new PlanResource($plan->fresh(self::DETAIL_RELATIONS)))->withValidation($summary);
    }
}
