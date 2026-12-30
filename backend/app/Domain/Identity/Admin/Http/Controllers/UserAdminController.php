<?php

namespace App\Domain\Identity\Admin\Http\Controllers;

use App\Domain\Identity\Admin\Http\Resources\RoleChangeResource;
use App\Domain\Identity\Admin\Http\Resources\UserAdminResource;
use App\Domain\Identity\Admin\Services\UserAdminService;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use App\Models\User;
use App\Support\Language\Language;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** `/admin/users` (API-SPEC 5.9). Reads: `admin:users-view`; writes: `admin:users` (Super Admin). */
class UserAdminController extends Controller
{
    public function __construct(private readonly UserAdminService $users) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $query = $request->validate([
            'role' => ['sometimes', 'string', 'max:200'],
            'active' => ['sometimes', Rule::in(['true', 'false', '1', '0', true, false, 1, 0])],
            'q' => ['sometimes', 'nullable', 'string', 'max:100'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $filters = [];
        if (isset($query['role'])) {
            $roles = array_values(array_filter(array_map('trim', explode(',', $query['role']))));
            $unknown = array_diff($roles, Role::ACTIVE);
            if ($unknown !== []) {
                throw ValidationException::withMessages(['role' => Language::pick('Penyaring peran tidak dikenal: ', 'Unknown role filter: ').implode(', ', $unknown)]);
            }
            $filters['role'] = $roles;
        }
        if (array_key_exists('active', $query)) {
            $filters['active'] = filter_var($query['active'], FILTER_VALIDATE_BOOLEAN);
        }
        if (($query['q'] ?? '') !== '') {
            $filters['q'] = $query['q'];
        }

        return UserAdminResource::collection($this->users->list($filters, (int) ($query['limit'] ?? 25)));
    }

    public function show(User $user)
    {
        Gate::authorize('view', $user);

        return new UserAdminResource($this->users->find($user->id));
    }

    /** APR-0018: the role and its permissions are chosen here; e-mail is optional, the login is the username. */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);
        $request->merge(['username' => mb_strtolower(trim((string) $request->input('username')))]);
        $email = trim((string) $request->input('email'));
        $request->merge(['email' => $email === '' ? null : mb_strtolower($email)]);

        $data = $request->validate([
            // The name of a chosen employee comes from the employee record.
            'employee_id' => ['sometimes', 'nullable', 'bail', 'uuid', Rule::exists('employees', 'id')->where('is_active', true)],
            'name' => ['required_without:employee_id', 'nullable', 'string', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9._-]+$/', $this->uniqueUsername()],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:190', $this->uniqueEmail()],
            'password' => ['required', 'string', ...PasswordPolicy::rules((string) ($request->input('email') ?? $request->input('username')))],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'department_id' => ['sometimes', 'nullable', 'bail', 'uuid', 'exists:departments,id'],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['required', 'string', Rule::in(Role::ACTIVE)],
            'permissions' => ['sometimes', 'array', 'max:100'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionCatalogue::codes())],
        ]);

        $user = $this->users->create($request->user(), $data);

        return (new UserAdminResource($this->users->find($user->id)))->response()->setStatusCode(201);
    }

    /** APR-0018: replace the user's permission list; applies at once, audited. */
    public function permissions(Request $request, User $user): JsonResponse
    {
        Gate::authorize('changePermissions', $user);

        $data = $request->validate([
            'permissions' => ['present', 'array', 'max:100'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionCatalogue::codes())],
        ]);

        $this->users->setPermissions($request->user(), $user, $data['permissions']);

        return (new UserAdminResource($this->users->find($user->id)))->response();
    }

    public function update(Request $request, User $user): JsonResponse
    {
        Gate::authorize('update', $user);
        if ($request->has('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'email:rfc', 'max:190', $this->uniqueEmail($user)],
            'password' => ['sometimes', 'string', ...PasswordPolicy::rules((string) ($request->input('email') ?? $user->email ?? $user->username))],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'department_id' => ['sometimes', 'nullable', 'bail', 'uuid', 'exists:departments,id'],
            'is_active' => ['sometimes', 'boolean'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        if (($data['reason'] ?? null) === null) {
            unset($data['reason']);
        }

        $result = $this->users->update($request->user(), $user, $data);

        if ($result['change'] !== null) {
            return response()->json([
                'changeId' => $result['change']->id,
                'status' => 'pending_confirmation',
                'expiresAt' => $result['change']->expires_at->toIso8601String(),
                'change' => (new RoleChangeResource($result['change']->loadMissing(['target', 'requester', 'pendingCredential:role_change_request_id,new_email,sets_password'])))->resolve($request),
                'warnings' => $result['warnings'],
            ], 202);
        }

        return (new UserAdminResource($this->users->find($user->id)))->response();
    }

    /** Username is unique case-insensitively (APR-0018); the `lower(username)` unique index backs it. */
    private function uniqueUsername(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (User::query()->whereRaw('lower(username) = ?', [mb_strtolower((string) $value)])->exists()) {
                $fail(__('validation.unique', ['attribute' => $attribute]));
            }
        };
    }

    /** E-mail is unique case-insensitively (SEC-T053-07); the `lower(email)` unique index backs it. */
    private function uniqueEmail(?User $ignore = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($ignore) {
            $taken = User::query()->whereRaw('lower(email) = ?', [mb_strtolower((string) $value)])
                ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->id))->exists();
            if ($taken) {
                $fail(__('validation.unique', ['attribute' => $attribute]));
            }
        };
    }
}
