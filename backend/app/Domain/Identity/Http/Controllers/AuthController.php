<?php

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Admin\Services\AdminNotifier;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Domain\Identity\Auth\DummyPasswordHash;
use App\Domain\Identity\Auth\LoginThrottle;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * PC-01 and SR-49 (SECURITY-PLAN 4.1). Order matters: lock or backoff is answered first (429, same for every
     * username), then the password is always checked (a dummy hash for an unknown or inactive account, so the time
     * does not tell), and only after a correct password may a role error (`FIELD_ONLY_ACCOUNT`) be answered.
     * The failure text is identical for an unknown user, an inactive user and a wrong password.
     */
    public function login(Request $request): JsonResponse
    {
        // APR-0018: the login name is `username`; `email` is still accepted for clients built before it.
        $data = $request->validate([
            'username' => ['required_without:email', 'nullable', 'string', 'max:190'],
            'email' => ['required_without:username', 'nullable', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
        $field = ($data['username'] ?? null) !== null ? 'username' : 'email';
        $login = mb_strtolower(trim((string) $data[$field]));
        $data['email'] = $login;

        $throttle = LoginThrottle::for(LoginThrottle::SCOPE_WEB, $login, $request->ip());
        $throttle->ensureAvailable();

        $user = $login === '' ? null : User::query()->whereRaw($field === 'username' ? 'lower(username) = ?' : 'lower(email) = ?', [$login])->first();
        $passwordOk = Hash::check($data['password'], $user?->password ?? DummyPasswordHash::value());

        if (! $user || ! $passwordOk || ! $user->is_active) {
            $locked = $throttle->recordFailure();
            AuditLogger::record('auth.login_failed', $user ?? new User, null, ['failures' => $throttle->failures()] + ($user ? [] : ['usernameRef' => self::usernameRef($data['email'])]));
            if ($throttle->suspectedAttack()) {
                AuditLogger::record('auth.suspected_attack', $user ?? new User, null, ['failuresPerHour' => LoginThrottle::ACCOUNT_SUSPECT_FAILURES] + ($user ? [] : ['usernameRef' => self::usernameRef($data['email'])]));
            }
            if ($locked) {
                AuditLogger::record('auth.locked', $user ?? new User, null, ['lockSeconds' => LoginThrottle::LOCK_SECONDS] + ($user ? [] : ['usernameRef' => self::usernameRef($data['email'])]));

                throw LoginThrottle::tooMany(LoginThrottle::LOCK_SECONDS);
            }

            throw ValidationException::withMessages([$field => ['INVALID_CREDENTIALS: '.ErrorCatalogue::message('INVALID_CREDENTIALS')]]);
        }

        $user->loadMissing('roles');
        $codes = $user->roles->pluck('code')->all();
        if ($codes !== [] && array_diff($codes, Role::FIELD) === []) {
            AuditLogger::record('auth.login_failed', $user, null, ['reason' => 'field_only_account']);

            throw ApiProblem::of('FIELD_ONLY_ACCOUNT');
        }

        $throttle->clear();
        $token = TokenIssuer::issueWeb($user, $data['device_name'] ?? 'api')->plainTextToken;

        AuditLogger::record('auth.login', $user, null, null, $user->id); // SEC-10: the actor is the user who just logged in

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user->load('roles', 'department')),
        ]);
    }

    /** A short keyed hash that lets an auditor tell attempts on the same unknown name apart without storing it. */
    private static function usernameRef(string $email): string
    {
        return substr(hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key')), 0, 16);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        // T-086 SR-40 (SECURITY-PLAN §8.1 `auth.logout`): who ended which kind of session; never the token itself.
        AuditLogger::record('auth.logout', $user, null, ['abilities' => $token?->abilities ?? []]);
        $token?->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user()->load('roles', 'department'))]);
    }

    /**
     * Self-service password change (APR-0012, SEC-T053-04): clears `must_change_password`. Reachable while the flag is
     * set. Keeps the current token and revokes every other one. Rules: `PasswordPolicy` (T-052).
     *
     * SEC-T053-14: when someone completes a FORCED change and holds `super_admin` or `manager`, the audit row carries
     * `forcedChange: true` and the Manager and all Super Admins are notified, because the requester who typed the
     * password could be the one who completes it (residual of the accepted design; T-052: single-use reset link).
     */
    public function changePassword(Request $request, RoleChangeService $roles, AdminNotifier $notifier): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'password' => ['required', 'string', 'different:current_password', ...PasswordPolicy::rules((string) ($user->email ?? $user->username))],
        ]);

        // A stolen token must not be able to guess the current password: the same lockout as login (PC-01), keyed on
        // the user id and IP, scope `password-change`.
        $throttle = LoginThrottle::for(LoginThrottle::SCOPE_PASSWORD_CHANGE, (string) $user->id, $request->ip());
        $throttle->ensureAvailable();
        if (! $user->is_active || ! Hash::check($data['current_password'], $user->password)) {
            if ($throttle->recordFailure()) {
                AuditLogger::record('auth.locked', $user, null, ['lockSeconds' => LoginThrottle::LOCK_SECONDS, 'scope' => LoginThrottle::SCOPE_PASSWORD_CHANGE]);

                throw LoginThrottle::tooMany(LoginThrottle::LOCK_SECONDS);
            }

            throw ValidationException::withMessages(['current_password' => ['CURRENT_PASSWORD_WRONG: '.ErrorCatalogue::message('CURRENT_PASSWORD_WRONG')]]);
        }
        $throttle->clear();

        $forced = (bool) $user->must_change_password;
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $current = $user->currentAccessToken();
        $currentId = $current instanceof PersonalAccessToken ? $current->id : null; // a session or test login has no stored token
        $user->tokens()->when($currentId, fn ($q, $id) => $q->where('id', '<>', $id))->delete();
        $privilegedForced = $forced && $roles->isPrivileged($user);
        AuditLogger::record('user.password_changed', $user, null, ['self' => true] + ($privilegedForced ? ['forcedChange' => true] : []));
        if ($privilegedForced) {
            $notifier->notifyOversight('user.forced_password_change_completed', [
                'targetUserId' => $user->id, 'targetName' => $user->name, 'actorUserId' => $user->id, 'actorName' => $user->name,
            ]);
        }

        return response()->json(['message' => 'Password changed', 'user' => $this->userPayload($user->load('roles', 'department'))]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'department' => $user->department ? ['id' => $user->department->id, 'code' => $user->department->code, 'name' => $user->department->name] : null,
            'roles' => $user->roles->pluck('code')->values(),
            // Effective permissions (APR-0018): the UI shows menus and actions from these; the API re-checks each call.
            'permissions' => collect($user->permissionCodes())->sort()->values(),
            'isPrimarySuperAdmin' => (bool) $user->is_primary_super_admin,
            'mustChangePassword' => (bool) $user->must_change_password,
        ];
    }
}
