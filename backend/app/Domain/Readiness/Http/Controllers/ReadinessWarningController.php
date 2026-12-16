<?php

namespace App\Domain\Readiness\Http\Controllers;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Fleet\Models\TripReadinessWarning;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Identity\Models\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

/**
 * `GET /readiness/warnings` (API-SPEC 4a, FR-025b, UF-19): warnings written by the daily re-check, for the Supervisor and
 * the Manager (`readiness:view`, SECURITY-PLAN). Default `status=open`; cursor paginated, newest first.
 * Resource names are the vehicle plate and the crew member's name only; no SIM or KTP number is ever read here.
 */
class ReadinessWarningController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! ($user?->is_active && $user->hasPermission('readiness:view') && ($user->hasRole(Role::SUPERVISOR) || $user->hasRole(Role::MANAGER)))) {
            throw new AuthorizationException;
        }

        $f = $request->validate([
            'tripId' => ['nullable', 'uuid'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'status' => ['nullable', Rule::in(['open', 'resolved', 'all'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $status = $f['status'] ?? 'open';

        $page = TripReadinessWarning::query()->with('trip:id,code,trip_date')
            ->when(isset($f['tripId']), fn ($q) => $q->where('trip_id', $f['tripId']))
            ->when(isset($f['dateFrom']) || isset($f['dateTo']), fn ($q) => $q->whereHas('trip', fn ($t) => $t
                ->when(isset($f['dateFrom']), fn ($w) => $w->whereDate('trip_date', '>=', $f['dateFrom']))
                ->when(isset($f['dateTo']), fn ($w) => $w->whereDate('trip_date', '<=', $f['dateTo']))))
            ->when($status === 'open', fn ($q) => $q->whereNull('resolved_at'))
            ->when($status === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->orderByDesc('raised_at')->orderBy('id')
            ->cursorPaginate($f['limit'] ?? 50);

        $rows = $page->getCollection();
        $vehicles = Vehicle::query()->whereIn('id', $rows->where('resource_type.value', 'vehicle')->pluck('resource_id'))->pluck('plate_no', 'id');
        $crew = CrewMember::query()->whereIn('id', $rows->where('resource_type.value', 'crew')->pluck('resource_id'))->pluck('name', 'id');

        return response()->json([
            'data' => $rows->map(fn (TripReadinessWarning $w) => [
                'id' => $w->id,
                'tripId' => $w->trip_id,
                'tripCode' => $w->trip?->code,
                'tripDate' => $w->trip?->trip_date?->toDateString(),
                'resourceType' => $w->resource_type->value,
                'resourceId' => $w->resource_id,
                'resourceName' => $w->resource_type->value === 'vehicle' ? ($vehicles[$w->resource_id] ?? null) : ($crew[$w->resource_id] ?? null),
                'code' => $w->code,
                'document' => $w->document,
                'expiresOn' => $w->expires_on?->toDateString(),
                'raisedAt' => $w->raised_at?->toIso8601String(),
                'resolvedAt' => $w->resolved_at?->toIso8601String(),
            ])->values(),
            'meta' => ['nextCursor' => $page->nextCursor()?->encode(), 'perPage' => $page->perPage()],
        ]);
    }
}
