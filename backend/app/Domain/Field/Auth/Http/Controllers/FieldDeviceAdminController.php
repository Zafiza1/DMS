<?php

namespace App\Domain\Field\Auth\Http\Controllers;

use App\Domain\Field\Auth\Services\FieldDeviceService;
use App\Domain\Field\Models\FieldDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/** `POST /admin/field-devices/{id}/revoke` and `/reenable` (API-SPEC 5.9/5.10, ADR-0006 D12). `{id}` is a `field_devices` row. */
class FieldDeviceAdminController extends Controller
{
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
