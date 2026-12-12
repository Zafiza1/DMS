<?php

namespace App\Domain\Locations\Http\Controllers;

use App\Domain\Locations\Models\Location;
use App\Domain\Locations\Services\LocationMigrationTool;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** `POST /locations/migrate-from-requests`: Super Admin only (SECURITY-PLAN 5.1). */
class LocationMigrationController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, LocationMigrationTool $tool): JsonResponse
    {
        $this->authorize('migrate', Location::class);
        $data = $request->validate(['dry_run' => ['sometimes', 'boolean']]);

        return response()->json(['data' => $tool->run((bool) ($data['dry_run'] ?? false))]);
    }
}
