<?php

namespace App\Domain\Identity\Admin\Http\Controllers;

use App\Domain\Identity\Admin\Exceptions\AdminProblem;
use App\Domain\Identity\Admin\Http\Resources\RoleChangeResource;
use App\Domain\Identity\Admin\Http\Resources\UserAdminResource;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Domain\Identity\Admin\Services\UserAdminService;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** `GET /admin/roles` and `POST /admin/users/{user}/roles` (API-SPEC 5.9). */
class RoleAdminController extends Controller
{
    public function __construct(private readonly RoleChangeService $changes, private readonly UserAdminService $users) {}

    /** The six active roles with their permissions (read only); retired roles are listed with `retired: true`. */
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        $roles = Role::query()->with('permissions:id,code')->orderBy('code')->get();

        return response()->json(['data' => $roles->map(fn (Role $role) => [
            'id' => $role->id,
            'code' => $role->code,
            'name' => $role->name,
            'channel' => $role->channel,
            'retired' => $role->isRetired() || ! in_array($role->code, Role::ACTIVE, true),
            'permissions' => $role->permissions->pluck('code')->sort()->values()->all(),
        ])->values()]);
    }

    public function changeRoles(Request $request, User $user): JsonResponse
    {
        Gate::authorize('changeRoles', $user);

        // `requires_confirmation`, `status` and the like in the body are not read: the server computes them.
        $data = $request->validate([
            'add' => ['sometimes', 'array', 'max:6'],
            'add.*' => ['string', Rule::in(Role::ACTIVE)],
            'remove' => ['sometimes', 'array', 'max:6'],
            'remove.*' => ['string', Rule::in(Role::ACTIVE)],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $reason = trim((string) ($data['reason'] ?? ''));
        if (mb_strlen($reason) < 5) {
            throw new AdminProblem(422, 'NOTE_REQUIRED', 'Catatan wajib diisi', [
                ['field' => 'reason', 'issue' => 'NOTE_REQUIRED', 'message' => 'Alasan perubahan peran wajib diisi (minimal 5 karakter).'],
            ]);
        }
        $add = array_values(array_unique($data['add'] ?? []));
        $remove = array_values(array_unique($data['remove'] ?? []));
        if (array_intersect($add, $remove) !== []) {
            throw AdminProblem::validation('remove', 'ROLE_IN_ADD_AND_REMOVE', 'Satu peran tidak boleh ditambah dan dihapus sekaligus.');
        }

        $result = $this->changes->requestRoles($request->user(), $user, $add, $remove, $reason);
        $change = $result['change']->loadMissing(['target', 'requester']);

        if (! $result['applied']) {
            return response()->json([
                'changeId' => $change->id,
                'status' => 'pending_confirmation',
                'expiresAt' => $change->expires_at->toIso8601String(),
                'change' => (new RoleChangeResource($change))->resolve($request),
                'warnings' => $result['warnings'],
            ], 202);
        }

        return response()->json([
            'changeId' => $change->id,
            'status' => 'applied',
            'change' => (new RoleChangeResource($change))->resolve($request),
            'user' => (new UserAdminResource($this->users->find($user->id)))->resolve($request),
            'warnings' => $result['warnings'],
        ]);
    }
}
