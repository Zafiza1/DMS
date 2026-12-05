<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Http\Requests\PlanRequest;
use App\Domain\Planning\Http\Resources\PlanResource;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Services\PlanBuilder;
use App\Domain\Planning\Services\PlanLifecycle;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/** Plan API (API-SPEC §5.2): list, detail, create/edit drafts (T-026) and lifecycle actions (T-027). */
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
        private readonly PlanLifecycle $lifecycle,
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

    public function validatePlan(Request $request, DistributionPlan $plan): JsonResponse
    {
        $this->authorize('validate', $plan);

        return response()->json(['data' => $this->checker->summary($plan)]);
    }

    public function submit(Request $request, DistributionPlan $plan): PlanResource
    {
        $this->authorize('submit', $plan);
        $data = $request->validate([
            'acknowledge_warnings' => ['sometimes', 'boolean'],
            'expected_updated_at' => ['sometimes', 'date'], // the version the planner looked at (409 when stale)
        ]);

        return $this->detail($this->lifecycle->submit($plan, $request->user(), (bool) ($data['acknowledge_warnings'] ?? false), $data['expected_updated_at'] ?? null));
    }

    public function approve(Request $request, DistributionPlan $plan): PlanResource
    {
        $this->authorize('approve', $plan);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'expected_updated_at' => ['required', 'date'], // the version the manager reviewed
        ]);

        return $this->detail($this->lifecycle->approve($plan, $request->user(), $data['note'] ?? null, $data['expected_updated_at']));
    }

    public function reject(Request $request, DistributionPlan $plan): PlanResource
    {
        $this->authorize('reject', $plan);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']]);

        return $this->detail($this->lifecycle->reject($plan, $request->user(), $data['note']));
    }

    public function cancel(Request $request, DistributionPlan $plan): PlanResource
    {
        $this->authorize('cancel', $plan);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']]);

        return $this->detail($this->lifecycle->cancel($plan, $request->user(), $data['note']));
    }

    /**
     * Detail with the constraint summary so the Plan Builder can show violations live (D-02).
     * Viewers who do not build plans (warehouse, fleet, auditor) do not get other plans' trip codes.
     */
    private function detail(DistributionPlan $plan): PlanResource
    {
        $summary = $this->checker->summary($plan->fresh());

        if (! request()->user()?->can('create', DistributionPlan::class)) {
            $summary['violations'] = array_map(function (array $violation) {
                unset($violation['context']['other_trip']);

                return $violation;
            }, $summary['violations']);
        }

        return (new PlanResource($plan->fresh(self::DETAIL_RELATIONS)))->withValidation($summary);
    }
}
