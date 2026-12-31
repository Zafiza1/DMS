<?php

namespace App\Domain\Fleet\Crew\Http\Controllers;

use App\Domain\Fleet\Crew\Services\CrewPresence;
use App\Domain\Fleet\Models\CrewMember;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Presence of drivers and helpers today. Names and roles only. */
class AttendanceController extends Controller
{
    public function __construct(private readonly CrewPresence $presence) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('fleet:view'), 403);

        return $this->board();
    }

    public function update(Request $request, CrewMember $crewMember): JsonResponse
    {
        abort_unless($request->user()->hasPermission('trip:assign'), 403);
        $data = $request->validate(['present' => ['required', 'boolean']]);
        abort_unless($crewMember->is_active, 404);
        $this->presence->mark($crewMember, (bool) $data['present'], $request->user());

        return $this->board();
    }

    private function board(): JsonResponse
    {
        return response()->json([
            'data' => $this->presence->board()->map(fn (array $row) => [
                'crewMemberId' => $row['member']->id,
                'name' => $row['member']->name,
                'role' => $row['member']->role->value,
                'hasLogin' => $row['member']->user_id !== null,
                'present' => $row['present'],
                'source' => $row['source'],
                'at' => $row['at']?->toIso8601String(),
                'by' => $row['by'],
            ])->values(),
            'meta' => ['date' => CrewPresence::today()->toDateString()],
        ]);
    }
}
