<?php

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        $token = TokenIssuer::issueWeb($user, $data['device_name'] ?? 'api')->plainTextToken;

        AuditLogger::record('auth.login', $user);

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user->load('roles', 'department')),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user()->load('roles', 'department'))]);
    }

    /**
     * Self-service password change (APR-0012, SEC-T053-04): clears `must_change_password`. Reachable while the flag is
     * set. Keeps the current token and revokes every other one. T-052 may harden the rules further.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::min(12), 'different:current_password', function (string $attribute, mixed $value, \Closure $fail) use ($user) {
                $local = explode('@', mb_strtolower($user->email))[0];
                if (str_contains(mb_strtolower($value), mb_strtolower($user->email)) || ($local !== '' && str_contains(mb_strtolower($value), $local))) {
                    $fail('The password must not contain your e-mail address.');
                }
            }],
        ]);
        if (! $user->is_active || ! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['Invalid credentials.']]);
        }

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $current = $user->currentAccessToken();
        $user->tokens()->when($current?->id, fn ($q, $id) => $q->where('id', '<>', $id))->delete();
        AuditLogger::record('user.password_changed', $user, null, ['self' => true]);

        return response()->json(['message' => 'Password changed', 'user' => $this->userPayload($user->load('roles', 'department'))]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'department' => $user->department ? ['id' => $user->department->id, 'code' => $user->department->code, 'name' => $user->department->name] : null,
            'roles' => $user->roles->pluck('code')->values(),
            'mustChangePassword' => (bool) $user->must_change_password,
        ];
    }
}
