<?php

namespace App\Domain\Requests\Http\Controllers;

use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Exceptions\RequestProblem;
use App\Domain\Requests\Http\Queries\ManualIntakeControlQuery;
use App\Domain\Requests\Http\Queries\RequestHistoryQuery;
use App\Domain\Requests\Http\Queries\RequestListQuery;
use App\Domain\Requests\Http\Requests\CancelDistributionRequest;
use App\Domain\Requests\Http\Requests\CloseDistributionRequest;
use App\Domain\Requests\Http\Requests\StoreDistributionRequest;
use App\Domain\Requests\Http\Requests\UpdateDistributionRequest;
use App\Domain\Requests\Http\Requests\UploadRequestAttachment;
use App\Domain\Requests\Http\Requests\ValidateDistributionRequest;
use App\Domain\Requests\Http\Resources\DistributionRequestResource;
use App\Domain\Requests\Http\Resources\RequestAttachmentResource;
use App\Domain\Requests\Http\Resources\RequestWarningResource;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestAttachment;
use App\Domain\Requests\Services\AttachmentService;
use App\Domain\Requests\Services\IntakeService;
use App\Domain\Requests\Services\RequestClosing;
use App\Domain\Requests\Services\RequestService;
use App\Domain\Requests\Services\RequestWarnings;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Requests API (API-SPEC 5.1). Business rules live in `IntakeService` and `RequestService`; this class maps HTTP. */
class DistributionRequestController extends Controller
{
    use AuthorizesRequests;

    private const DETAIL = ['requestType', 'requester.department', 'department', 'items', 'locations.master:id,region,city,latitude,longitude', 'attachments', 'approvals.approver', 'validator', 'enteredBy', 'openWarnings'];

    public function __construct(
        private readonly RequestService $requests,
        private readonly IntakeService $intake,
        private readonly AttachmentService $attachments,
        private readonly RequestWarnings $warnings,
    ) {}

    /** List and Distribution queue (FR-010, T-029): filters, queue sorts and linked plan live in RequestListQuery. */
    public function index(Request $request, RequestListQuery $list): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DistributionRequest::class);

        return DistributionRequestResource::collection($list->paginate($request, $request->user()));
    }

    /** Counts per status (+ overdue, urgent) for the list's summary cards; same filters as the list. */
    public function summary(Request $request, RequestListQuery $list): JsonResponse
    {
        $this->authorize('viewAny', DistributionRequest::class);

        return response()->json(['data' => $list->summary($request, $request->user())]);
    }

    /** Log of every step of every request, or of one request with `?request=`. */
    public function history(Request $request, RequestHistoryQuery $history): JsonResponse
    {
        $this->authorize('viewAny', DistributionRequest::class);

        return response()->json($history->page($request));
    }

    /** Manual requests without evidence and the urgent share per enterer (FR-003a). */
    public function controlView(Request $request, ManualIntakeControlQuery $control): AnonymousResourceCollection
    {
        $this->authorize('viewControl', DistributionRequest::class);

        return DistributionRequestResource::collection($control->paginate($request))
            ->additional(['enterers' => $control->enterers($request), 'erpAnomalies' => $control->erpAnomalies()]);
    }

    /** Manual request as `draft`, entered by Admin Distribusi (FR-001, FR-003, FR-004). */
    public function store(StoreDistributionRequest $request): JsonResponse
    {
        $model = $this->intake->create($request->validated(), $request->user());

        return (new DistributionRequestResource($model))->response()->setStatusCode(201);
    }

    public function show(DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('view', $distributionRequest);

        // A validator who entered or submitted this request is told why they cannot decide it (SOD-01/02), only
        // while a decision is due; others get null.
        $viewer = request()->user();
        $sodBlock = $distributionRequest->status === RequestStatus::InReview && $viewer?->hasPermission('request:validate')
            ? $this->requests->separationOfDutiesBlock($distributionRequest, $viewer)
            : null;

        return (new DistributionRequestResource($distributionRequest->load(self::DETAIL)))->withViewerSodBlock($sodBlock);
    }

    public function update(UpdateDistributionRequest $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('update', $distributionRequest);

        return new DistributionRequestResource($this->intake->update($distributionRequest, $request->validated(), $request->user()));
    }

    public function submit(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('submit', $distributionRequest);

        return new DistributionRequestResource($this->intake->submit($distributionRequest, $request->user())->load(self::DETAIL));
    }

    /** Distribution validation, return for revision and reject (FR-007, SOD-01/02). */
    public function validateRequest(ValidateDistributionRequest $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('decide', $distributionRequest);

        return new DistributionRequestResource($this->requests->decide($distributionRequest, $request->user(), $request->validated())->load(self::DETAIL));
    }

    public function cancel(CancelDistributionRequest $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('cancel', $distributionRequest);

        return new DistributionRequestResource($this->requests->cancel($distributionRequest, $request->user(), $request->validated()['note'])->load(self::DETAIL));
    }

    /** What was delivered, per line and per trip, and the follow-up requests. */
    public function delivery(DistributionRequest $distributionRequest, RequestClosing $closing): JsonResponse
    {
        $this->authorize('view', $distributionRequest);

        return response()->json(['data' => $closing->summary($distributionRequest->load('items'), request()->user()->hasPermission('trip:evidence-view'))]);
    }

    public function close(CloseDistributionRequest $request, DistributionRequest $distributionRequest, RequestClosing $closing): DistributionRequestResource
    {
        $this->authorize('close', $distributionRequest);

        return new DistributionRequestResource($closing->close($distributionRequest, $request->user(), $request->validated())->load(self::DETAIL));
    }

    /** `/decide` and `/emergency-approve`: department approval and the emergency path are gone (CR-0001, APR-0008). */
    public function retired(): never
    {
        throw RequestProblem::endpointRetired();
    }

    /** Open and acknowledged soft warnings of one request. */
    public function warnings(DistributionRequest $distributionRequest): AnonymousResourceCollection
    {
        $this->authorize('viewWarnings', $distributionRequest);

        $distributionRequest->loadMissing(['items', 'locations']);

        return RequestWarningResource::collection($this->warnings->active($distributionRequest)->each->setRelation('request', $distributionRequest));
    }

    /** "Tandai sudah dibaca": acknowledge one warning; 404 when the request has no such warning. */
    public function dismissWarning(Request $request, DistributionRequest $distributionRequest, string $code): JsonResponse
    {
        $this->authorize('dismissWarning', $distributionRequest);

        $distributionRequest->loadMissing(['items', 'locations']);

        // Wrapped by hand: Laravel does not wrap a resource that has a `data` field of its own.
        return response()->json(['data' => new RequestWarningResource($this->warnings->dismiss($distributionRequest, $code, $request->user())->setRelation('request', $distributionRequest))]);
    }

    public function storeAttachment(UploadRequestAttachment $request, DistributionRequest $distributionRequest): JsonResponse
    {
        $this->authorize('update', $distributionRequest);
        $attachment = $this->attachments->store(
            $distributionRequest, $request->file('file'), $request->validated()['purpose'] ?? 'evidence', $request->user(),
        );

        return (new RequestAttachmentResource($attachment))->response()->setStatusCode(201);
    }

    public function downloadAttachment(Request $request, RequestAttachment $attachment): StreamedResponse
    {
        $dr = $attachment->request;
        abort_unless($dr && $request->user()->can('view', $dr), 403);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        $response = Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
