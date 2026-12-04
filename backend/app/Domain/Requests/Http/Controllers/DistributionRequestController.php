<?php

namespace App\Domain\Requests\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Enums\ApprovalAction;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Http\Requests\StoreDistributionRequest;
use App\Domain\Requests\Http\Resources\DistributionRequestResource;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestAttachment;
use App\Domain\Requests\Services\RequestService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DistributionRequestController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly RequestService $requests) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DistributionRequest::class);

        $user = $request->user();

        $query = DistributionRequest::query()
            ->with(['requestType', 'requester.department', 'department'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        // Requesters see only their own requests unless they hold a distribution role.
        if (! $user->hasAnyRole(['admin', 'manager', 'planner', 'auditor'])
            && ! ($user->hasRole('approver') && $user->department_id)) {
            $query->where('requester_user_id', $user->id);
        } elseif ($user->hasRole('approver') && ! $user->hasAnyRole(['admin', 'manager', 'planner', 'auditor'])) {
            $query->where('department_id', $user->department_id);
        }

        $query
            ->when($request->string('status')->isNotEmpty(), fn ($q) => $q->whereIn('status', explode(',', $request->string('status')->toString())))
            ->when($request->string('type')->isNotEmpty(), fn ($q) => $q->whereHas('requestType', fn ($t) => $t->where('code', $request->string('type'))))
            ->when($request->string('priority')->isNotEmpty(), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->boolean('emergency'), fn ($q) => $q->where('is_emergency', true))
            ->when($request->filled('dueBefore'), fn ($q) => $q->where('needed_by', '<=', $request->date('dueBefore')))
            ->when($request->filled('dueAfter'), fn ($q) => $q->where('needed_by', '>=', $request->date('dueAfter')));

        return DistributionRequestResource::collection(
            $query->cursorPaginate(min((int) $request->integer('limit', 20), 100))
        );
    }

    public function store(StoreDistributionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $model = DB::transaction(function () use ($data, $user, $request) {
            $dr = DistributionRequest::create([
                'code' => $this->requests->nextCode(),
                'request_type_id' => $data['request_type_id'],
                'requester_user_id' => $user->id,
                'department_id' => $user->department_id,
                'business_ref_type' => $data['business_ref_type'] ?? null,
                'business_ref_no' => $data['business_ref_no'] ?? null,
                // Requester's priority; Distribution sets the operational one at validation.
                'requested_priority' => $data['priority'],
                'priority' => $data['priority'],
                'is_emergency' => $data['is_emergency'] ?? false,
                'emergency_reason' => ($data['is_emergency'] ?? false) ? $data['emergency_reason'] : null,
                'needed_by' => $data['needed_by'] ?? null,
                'special_requirements' => $data['special_requirements'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => RequestStatus::Submitted,
                'submitted_at' => now(),
            ]);

            foreach ($data['items'] as $i => $item) {
                $dr->items()->create($item + ['line_no' => $i + 1]);
            }

            foreach ($data['locations'] as $loc) {
                $dr->locations()->create($loc);
            }

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store("requests/{$dr->id}", 'local');
                $dr->attachments()->create([
                    'file_path' => $path,
                    'mime' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'original_name' => $file->getClientOriginalName(),
                    'uploaded_by' => $user->id,
                ]);
            }

            AuditLogger::record('request.created', $dr, null, [
                'code' => $dr->code,
                'requested_priority' => $dr->requested_priority->value,
                'is_emergency' => $dr->is_emergency,
                'emergency_reason' => $dr->emergency_reason,
            ]);

            return $dr;
        });

        return (new DistributionRequestResource($model->load(['requestType', 'requester.department', 'department', 'items', 'locations', 'attachments', 'approvals.approver', 'validator'])))
            ->response()->setStatusCode(201);
    }

    public function show(DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('view', $distributionRequest);

        return new DistributionRequestResource(
            $distributionRequest->load(['requestType', 'requester.department', 'department', 'items', 'locations', 'attachments', 'approvals.approver', 'validator'])
        );
    }

    public function update(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('update', $distributionRequest);

        $data = $request->validate([
            'business_ref_type' => ['nullable', 'string', 'max:20'],
            'business_ref_no' => ['nullable', 'string', 'max:60'],
            'priority' => ['sometimes', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'needed_by' => ['nullable', 'date'],
            'special_requirements' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.direction' => ['required_with:items', Rule::in(['outbound', 'inbound', 'transfer', 'service'])],
            'items.*.description' => ['required_with:items', 'string', 'max:500'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0'],
            'items.*.uom' => ['nullable', 'string', 'max:20'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_m3' => ['nullable', 'numeric', 'min:0'],
            'items.*.asset_tracking_mode' => ['nullable', Rule::in(['none', 'qty', 'serial'])],
            'items.*.cargo_class' => ['nullable', Rule::in(CargoClass::values())],
            'locations' => ['sometimes', 'array', 'min:2'],
            'locations.*.seq' => ['required_with:locations', 'integer', 'min:1'],
            'locations.*.role' => ['required_with:locations', Rule::in(['pickup', 'delivery', 'service_point', 'return'])],
            'locations.*.location_name' => ['required_with:locations', 'string', 'max:200'],
            'locations.*.address' => ['nullable', 'string', 'max:1000'],
            'locations.*.contact_name' => ['nullable', 'string', 'max:120'],
            'locations.*.contact_phone' => ['nullable', 'string', 'max:30'],
            'locations.*.time_window_start' => ['nullable', 'date_format:H:i'],
            'locations.*.time_window_end' => ['nullable', 'date_format:H:i', 'after:locations.*.time_window_start'],
        ]);

        if (isset($data['priority'])) {
            // During revision the requester changes their requested priority; Distribution re-sets the operational one.
            $data['requested_priority'] = $data['priority'];
        }

        DB::transaction(function () use ($distributionRequest, $data) {
            $before = $distributionRequest->only(['business_ref_type', 'business_ref_no', 'requested_priority', 'priority', 'needed_by', 'description', 'special_requirements']);

            $distributionRequest->update(collect($data)->only([
                'business_ref_type', 'business_ref_no', 'requested_priority', 'priority', 'needed_by',
                'special_requirements', 'description',
            ])->all());

            if (isset($data['items'])) {
                $distributionRequest->items()->delete();
                foreach ($data['items'] as $i => $item) {
                    $distributionRequest->items()->create($item + ['line_no' => $i + 1]);
                }
            }

            if (isset($data['locations'])) {
                $distributionRequest->locations()->delete();
                foreach ($data['locations'] as $loc) {
                    $distributionRequest->locations()->create($loc);
                }
            }

            AuditLogger::record('request.updated', $distributionRequest, $before, $data);
        });

        return new DistributionRequestResource(
            $distributionRequest->fresh(['requestType', 'requester.department', 'department', 'items', 'locations', 'attachments', 'approvals.approver', 'validator'])
        );
    }

    public function submit(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('submit', $distributionRequest);

        $model = $this->requests->transition($distributionRequest, RequestStatus::Submitted, $request->user());

        return new DistributionRequestResource($model);
    }

    public function decide(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('decide', $distributionRequest);

        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'revision'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = match ($data['action']) {
            // Dept approval hands the request to Distribution's queue (FR-007).
            'approve' => RequestStatus::InReview,
            'reject' => RequestStatus::Rejected,
            'revision' => RequestStatus::Revision,
        };

        $action = ApprovalAction::from($data['action']);
        $model = $this->requests->transition($distributionRequest, $target, $request->user(), $data['note'] ?? null, $action);

        return new DistributionRequestResource($model);
    }

    /** Distribution validation & operational priority (FR-007). */
    public function validateRequest(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('validate', $distributionRequest);

        $data = $request->validate([
            'decision' => ['required', Rule::in(['validate', 'reject', 'revision'])],
            'priority' => ['required_if:decision,validate', 'nullable', Rule::enum(RequestPriority::class)],
            'note' => ['required_unless:decision,validate', 'nullable', 'string', 'max:1000'],
        ]);

        [$target, $action, $attributes] = match ($data['decision']) {
            'validate' => [RequestStatus::Validated, ApprovalAction::Validate, ['priority' => $data['priority']]],
            'reject' => [RequestStatus::Rejected, ApprovalAction::Reject, []],
            'revision' => [RequestStatus::Revision, ApprovalAction::Revision, []],
        };

        $model = $this->requests->transition(
            $distributionRequest, $target, $request->user(), $data['note'] ?? null, $action, $attributes
        );

        return new DistributionRequestResource($model);
    }

    public function emergencyApprove(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('emergencyApprove', $distributionRequest);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $model = $this->requests->transition(
            $distributionRequest, RequestStatus::Validated, $request->user(),
            $data['note'] ?? 'Emergency approval', ApprovalAction::EmergencyApprove
        );

        return new DistributionRequestResource($model);
    }

    public function cancel(Request $request, DistributionRequest $distributionRequest): DistributionRequestResource
    {
        $this->authorize('cancel', $distributionRequest);

        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);

        $model = $this->requests->transition($distributionRequest, RequestStatus::Cancelled, $request->user(), $data['note'] ?? null);

        return new DistributionRequestResource($model);
    }

    public function downloadAttachment(Request $request, RequestAttachment $attachment): Response
    {
        $dr = $attachment->request;
        abort_unless($dr && $request->user()->can('view', $dr), 403);

        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
