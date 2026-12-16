<?php

namespace App\Domain\Identity\Http\Controllers;

use App\Domain\Identity\Models\Department;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Department lookup for the request form and list filters (T-078 follow-up). */
class DepartmentController extends Controller
{
    /** Upper bound on returned rows; the master is small, this only guards against runaway data. */
    private const MAX_ROWS = 500;

    /** Active departments ordered by name: `{data: [{id, code, name}]}`. Needs `request:view`. */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('request:view'), 403);

        $departments = Department::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->orderBy('code')
            ->limit(self::MAX_ROWS)
            ->get(['id', 'code', 'name']);

        return response()->json(['data' => $departments->map(fn (Department $department) => [
            'id' => $department->id,
            'code' => $department->code,
            'name' => $department->name,
        ])->values()]);
    }
}
