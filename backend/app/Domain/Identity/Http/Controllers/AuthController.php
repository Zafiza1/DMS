<?php

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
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

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'department' => $user->department ? ['id' => $user->department->id, 'code' => $user->department->code, 'name' => $user->department->name] : null,
            'roles' => $user->roles->pluck('code')->values(),
        ];
    }
}
