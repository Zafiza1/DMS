<?php

namespace App\Domain\Field\Auth\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Auth\Services\FieldDeviceService;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Identity\Auth\DummyPasswordHash;
use App\Domain\Identity\Auth\LoginThrottle;
use App\Domain\Identity\Auth\PasswordPolicy;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class FieldAuthController extends Controller
{
    /**
     * `POST /auth/field-login` (API-SPEC 5.10, ADR-0006 D4, SR-42, SR-49). Same order as the web login (PC-01): lock or
     * backoff first (429, scope `field`, so a web lock does not stop a driver), then the password is ALWAYS checked
     * (dummy hash for an unknown name), one failure text for unknown user and wrong password, and only a caller who
     * proved the password hears about the account (`ACCOUNT_INACTIVE`), role or crew record
     * (`ROLE_NOT_ALLOWED_ON_FIELD`) or a revoked device (`DEVICE_REVOKED`). `username` is the user's e-mail.
     */
    public function login(Request $request, FieldDeviceService $devices): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH],
            'device_name' => ['nullable', 'string', 'max:100'],
            'device_id' => ['required', 'uuid'],
        ]);
        $deviceId = strtolower($data['device_id']);

        $throttle = LoginThrottle::for(LoginThrottle::SCOPE_FIELD, $data['username'], $request->ip());
        $throttle->ensureAvailable();

        $user = User::where('email', $data['username'])->first();
        $passwordOk = Hash::check($data['password'], $user?->password ?? DummyPasswordHash::value());

        if (! $user || ! $passwordOk) {
            $ref = $user ? [] : ['usernameRef' => self::usernameRef($data['username'])];
            $locked = $throttle->recordFailure();
            AuditLogger::record('auth.login_failed', $user ?? new User, null, ['scope' => 'field', 'failures' => $throttle->failures()] + $ref);
            if ($throttle->suspectedAttack()) {
                AuditLogger::record('auth.suspected_attack', $user ?? new User, null, ['scope' => 'field', 'failuresPerHour' => LoginThrottle::ACCOUNT_SUSPECT_FAILURES] + $ref);
            }
            if ($locked) {
                AuditLogger::record('auth.locked', $user ?? new User, null, ['scope' => 'field', 'lockSeconds' => LoginThrottle::LOCK_SECONDS] + $ref);

                throw LoginThrottle::tooMany(LoginThrottle::LOCK_SECONDS);
            }

            throw ApiProblem::of('UNAUTHENTICATED');
        }

        // The password is proven: the lockout has done its job. Cleared here, outside any transaction (review F4).
        $throttle->clear();

        $reason = $this->refusal($user, $deviceId, $devices);
        if ($reason !== null) {
            AuditLogger::record('auth.login_failed', $user, null, ['scope' => 'field', 'reason' => $reason], $user->id);

            throw match ($reason) {
                'account_inactive' => ApiProblem::of('ACCOUNT_INACTIVE'),
                'role_not_allowed' => ApiProblem::of('ROLE_NOT_ALLOWED_ON_FIELD'),
                default => ApiProblem::of('DEVICE_REVOKED'),
            };
        }

        $crew = CrewMember::where('user_id', $user->id)->where('is_active', true)->firstOrFail();
        $new = $devices->issue($user, $deviceId, $data['device_name'] ?? null);

        AuditLogger::record('auth.field_login', $user, null, ['deviceId' => $deviceId], $user->id); // SEC-10: the actor is the user who just logged in

        $roles = $user->roles->pluck('code')->all();

        return response()->json([
            'token' => $new->plainTextToken,
            'expiresAt' => $new->accessToken->expires_at->toIso8601String(),
            'mustChangePassword' => (bool) $user->must_change_password,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => in_array(Role::DRIVER, $roles, true) ? Role::DRIVER : Role::HELPER,
                'crewMemberId' => $crew->id,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    /** `GET /field/session`: token and device state; an expired, revoked or mismatched session never gets here (401 `SESSION_EXPIRED`). */
    public function session(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        return response()->json([
            'userId' => $request->user()->id,
            'deviceId' => $token instanceof PersonalAccessToken && $token->device_id !== null ? strtolower((string) $token->device_id) : null,
            'expiresAt' => $token instanceof PersonalAccessToken ? $token->expires_at?->toIso8601String() : null,
            'serverTime' => now()->toIso8601String(),
        ]);
    }

    /** @return string|null audit reason: account_inactive, role_not_allowed or device_revoked */
    private function refusal(User $user, string $deviceId, FieldDeviceService $devices): ?string
    {
        if (! $user->is_active) {
            return 'account_inactive';
        }

        $user->loadMissing('roles');
        $isField = array_intersect($user->roles->pluck('code')->all(), Role::FIELD) !== [];
        if (! $isField || ! CrewMember::where('user_id', $user->id)->where('is_active', true)->exists()) {
            return 'role_not_allowed';
        }

        return $devices->isRevoked($deviceId) ? 'device_revoked' : null;
    }

    /** A short keyed hash that lets an auditor tell attempts on the same unknown name apart without storing it. */
    private static function usernameRef(string $username): string
    {
        return substr(hash_hmac('sha256', mb_strtolower(trim($username)), (string) config('app.key')), 0, 16);
    }
}
