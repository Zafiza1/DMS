<?php

namespace App\Domain\Identity\Admin\Http\Controllers;

use App\Domain\Identity\Admin\Http\Resources\RoleChangeResource;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Domain\Identity\Models\RoleChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** `/admin/role-changes` (API-SPEC 5.9, SCR-18): list, confirm, reject (Super Admin or Manager, APR-0011), cancel (requester). */
class RoleChangeController extends Controller
{
    public function __construct(private readonly RoleChangeService $changes) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', RoleChangeRequest::class);

        $query = $request->validate([
            'status' => ['sometimes', Rule::in([
                RoleChangeRequest::STATUS_PENDING, RoleChangeRequest::STATUS_APPLIED, RoleChangeRequest::STATUS_REJECTED,
                RoleChangeRequest::STATUS_CANCELLED, RoleChangeRequest::STATUS_EXPIRED,
            ])],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return RoleChangeResource::collection(
            RoleChangeRequest::query()
                ->with(['target:id,name', 'requester:id,name', 'pendingCredential:role_change_request_id,new_email,sets_password'])
                ->when(isset($query['status']), fn ($q) => $q->where('status', $query['status']))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->cursorPaginate((int) ($query['limit'] ?? 25))
        );
    }

    public function confirm(Request $request, RoleChangeRequest $change)
    {
        Gate::authorize('confirm', $change);

        return $this->respond($this->changes->confirm($request->user(), $change->id));
    }

    public function reject(Request $request, RoleChangeRequest $change)
    {
        Gate::authorize('reject', $change);

        return $this->respond($this->changes->reject($request->user(), $change->id));
    }

    public function cancel(Request $request, RoleChangeRequest $change)
    {
        Gate::authorize('cancel', $change);

        return $this->respond($this->changes->cancel($request->user(), $change->id));
    }

    private function respond(RoleChangeRequest $change)
    {
        return new RoleChangeResource($change->load(['target:id,name', 'requester:id,name', 'pendingCredential:role_change_request_id,new_email,sets_password']));
    }
}
