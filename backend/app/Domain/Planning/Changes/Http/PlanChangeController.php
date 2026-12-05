<?php

namespace App\Domain\Planning\Changes\Http;

use App\Domain\Planning\Changes\PlanChangeService;
use App\Domain\Planning\Constraints\ConstraintRefusal;
use App\Domain\Planning\Enums\PlanChangeKind;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\PlanChangeRequest;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/** Controlled changes to active plans (T-028, API-SPEC §5.2, FR-017). */
class PlanChangeController extends Controller
{
    use AuthorizesRequests;

    private const RELATIONS = ['plan:id,code,version,status', 'requester:id,name', 'decider:id,name'];

    public function __construct(private readonly PlanChangeService $changes) {}

    public function index(DistributionPlan $plan): AnonymousResourceCollection
    {
        $this->authorize('view', $plan);

        return PlanChangeResource::collection(
            $plan->changeRequests()->with(self::RELATIONS)->limit(100)->get()
        );
    }

    public function store(StorePlanChangeRequest $request, DistributionPlan $plan): JsonResponse
    {
        $result = $this->changes->request(
            $plan,
            $request->user(),
            PlanChangeKind::from($request->validated('kind')),
            $request->validated('reason'),
            (int) $request->validated('base_version'),
            $request->proposal(),
            (bool) $request->validated('acknowledge_warnings', false),
        );

        return (new PlanChangeResource($result['change']->load(self::RELATIONS)))
            ->withValidation(ConstraintRefusal::summary($result['violations']))
            ->response()->setStatusCode(201);
    }

    public function show(PlanChangeRequest $planChange): PlanChangeResource
    {
        $this->authorize('view', $planChange);

        return new PlanChangeResource($planChange->load(self::RELATIONS));
    }

    public function approve(Request $request, PlanChangeRequest $planChange): PlanChangeResource
    {
        $this->authorize('decide', $planChange);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $result = $this->changes->approve($planChange, $request->user(), $data['note'] ?? null);

        return new PlanChangeResource($result['change']->load(self::RELATIONS));
    }

    public function reject(Request $request, PlanChangeRequest $planChange): PlanChangeResource
    {
        $this->authorize('decide', $planChange);
        $data = $request->validate(['note' => ['required', 'string', 'min:5', 'max:1000']]);

        return new PlanChangeResource($this->changes->reject($planChange, $request->user(), $data['note'])->load(self::RELATIONS));
    }

    public function cancel(Request $request, PlanChangeRequest $planChange): PlanChangeResource
    {
        $this->authorize('cancel', $planChange);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        return new PlanChangeResource($this->changes->cancel($planChange, $request->user(), $data['note'] ?? null)->load(self::RELATIONS));
    }
}
