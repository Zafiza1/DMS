<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Planning\Constraints\PlanConstraintChecker;
use App\Domain\Planning\Http\Queries\PlanListFilters;
use App\Domain\Planning\Http\Queries\PlanListSummary;
use App\Domain\Planning\Http\Queries\PlanPoolQuery;
use App\Domain\Planning\Http\Requests\AllocationRequest;
use App\Domain\Planning\Http\Requests\PlanRequest;
use App\Domain\Planning\Http\Resources\PlanResource;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanVersion;
use App\Domain\Planning\Services\CylinderAllocator;
use App\Domain\Planning\Services\PlanBuilder;
use App\Domain\Planning\Services\PlanLifecycle;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/** Plan API (API-SPEC §5.2): list, detail, create/edit drafts (T-026) and lifecycle actions (T-027). */
class PlanController extends Controller
{
    use AuthorizesRequests;

    private const DETAIL_RELATIONS = [
        'creator:id,name', 'submitter:id,name', 'approver:id,name',
        'shipments.request:id,code',
        'trips.vehicle', 'trips.loadingLocation:id,code,name,company', 'trips.crew.member:id,name', 'trips.jobs.shipment.request:id,code', 'trips.stops', 'loadingDocuments',
    ];

    public function __construct(
        private readonly PlanBuilder $builder,
        private readonly PlanConstraintChecker $checker,
        private readonly PlanLifecycle $lifecycle,
        private readonly CylinderAllocator $allocator,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DistributionPlan::class);

        $filters = PlanListFilters::validated($request);

        $plans = PlanListFilters::apply(DistributionPlan::query()->with('creator:id,name'), $filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($filters['limit'] ?? 20);
        PlanListSummary::attach($plans->getCollection());

        return PlanResource::collection($plans);
    }

    /** Orders still to plan, filterable (FR-012a). Registered before `/plans/{plan}`. */
    public function pool(Request $request, PlanPoolQuery $pool): JsonResponse
    {
        $this->authorize('create', DistributionPlan::class);

        return response()->json($pool->run($request));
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

    /** Cylinder unit moves between trips of a draft plan (FR-016a/c); the plan comes back with its validation. */
    public function allocate(AllocationRequest $request, DistributionPlan $plan): PlanResource
    {
        return $this->detail($this->allocator->apply($plan, $request->validated()));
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

    /**
     * Approved versions, newest first (FR-017): who approved what and which change produced it. The
     * snapshot holds codes, crew ids and quantities; findings get the same redaction as the detail.
     */
    public function versions(Request $request, DistributionPlan $plan): JsonResponse
    {
        $this->authorize('view', $plan);
        $redact = ! $request->user()->can('create', DistributionPlan::class);

        $versions = PlanVersion::query()->with('creator:id,name')
            ->where('plan_id', $plan->id)->orderByDesc('version')->limit(100)->get()
            ->map(function (PlanVersion $v) use ($redact) {
                $snapshot = $v->snapshot;
                if ($redact) {
                    $snapshot['violations_at_approval'] = $this->redactViolations($snapshot['violations_at_approval'] ?? []);
                }

                return [
                    'version' => $v->version,
                    'createdAt' => $v->created_at?->toIso8601String(),
                    'createdBy' => $v->creator?->name,
                    'change' => $snapshot['change'] ?? null,
                    'snapshot' => $snapshot,
                ];
            });

        return response()->json(['data' => $versions->values()]);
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
            $summary['violations'] = $this->redactViolations($summary['violations']);
        }

        return (new PlanResource($plan->fresh(self::DETAIL_RELATIONS)))
            ->withValidation($summary)
            ->withLastDecision($this->lastDecision($plan));
    }

    /**
     * Viewers who do not build plans (warehouse, fleet, auditor) do not get other plans' trip codes.
     *
     * @param  list<array<string, mixed>>  $violations
     * @return list<array<string, mixed>>
     */
    private function redactViolations(array $violations): array
    {
        return array_map(function (array $violation): array {
            unset($violation['context']['other_trip']);

            return $violation;
        }, $violations);
    }

    /** @return array{action: string, note: ?string, at: ?string, by: ?string}|null */
    private function lastDecision(DistributionPlan $plan): ?array
    {
        $entry = AuditLog::query()->with('actor:id,name')
            ->where('entity_type', $plan->getMorphClass())->where('entity_id', $plan->id)
            ->whereIn('action', ['plan.rejected', 'plan.cancelled'])
            ->orderByDesc('created_at')->orderByDesc('id')->first();

        return $entry === null ? null : [
            'action' => str_replace('plan.', '', $entry->action),
            'note' => $entry->after['note'] ?? null,
            'at' => $entry->created_at?->toIso8601String(),
            'by' => $entry->actor?->name,
        ];
    }
}
