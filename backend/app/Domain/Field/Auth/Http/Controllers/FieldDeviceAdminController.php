<?php

namespace App\Domain\Field\Auth\Http\Controllers;

use App\Domain\Field\Auth\Services\FieldDeviceService;
use App\Domain\Field\Models\FieldDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** `POST /admin/field-devices/{id}/revoke` and `/reenable` (API-SPEC 5.9/5.10, ADR-0006 D12). `{id}` is a `field_devices` row. */
class FieldDeviceAdminController extends Controller
{
    /** `GET /admin/field-devices?user=<uuid>&status=active|revoked&limit=&cursor=`: newest activity first; no token data. */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FieldDevice::class);
        $q = $request->validate([
            'user' => ['sometimes', 'uuid'],
            'status' => ['sometimes', Rule::in(['active', 'revoked'])],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = FieldDevice::query()->with('user:id,name')
            ->when(isset($q['user']), fn ($b) => $b->where('user_id', $q['user']))
            ->when(($q['status'] ?? null) === 'active', fn ($b) => $b->whereNull('revoked_at'))
            ->when(($q['status'] ?? null) === 'revoked', fn ($b) => $b->whereNotNull('revoked_at'))
            ->orderByDesc('last_seen_at')->orderByDesc('id')
            ->cursorPaginate((int) ($q['limit'] ?? 25));

        return response()->json([
            'data' => collect($page->items())->map(fn (FieldDevice $d) => [
                'id' => $d->id,
                'deviceId' => $d->device_id,
                'deviceName' => $d->device_name,
                'user' => ['id' => $d->user_id, 'name' => $d->user?->name],
                'firstSeenAt' => $d->first_seen_at?->toIso8601String(),
                'lastSeenAt' => $d->last_seen_at?->toIso8601String(),
                'revoked' => $d->isRevoked(),
                'revokedAt' => $d->revoked_at?->toIso8601String(),
                'revokeReason' => $d->revoke_reason,
            ])->all(),
            'meta' => ['nextCursor' => $page->nextCursor()?->encode(), 'prevCursor' => $page->previousCursor()?->encode()],
        ]);
    }

    public function revoke(Request $request, FieldDevice $fieldDevice, FieldDeviceService $devices): JsonResponse
    {
        Gate::authorize('revoke', $fieldDevice);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:120']]);

        $revoked = $devices->revoke($fieldDevice, $request->user(), $data['reason'] ?? null);

        return response()->json(['deviceId' => $fieldDevice->device_id, 'revoked' => true, 'tokensRevoked' => $revoked]);
    }

    public function reenable(Request $request, FieldDevice $fieldDevice, FieldDeviceService $devices): JsonResponse
    {
        Gate::authorize('reenable', $fieldDevice);

        $devices->reenable($fieldDevice, $request->user());

        return response()->json(['deviceId' => $fieldDevice->device_id, 'revoked' => false]);
    }
}
