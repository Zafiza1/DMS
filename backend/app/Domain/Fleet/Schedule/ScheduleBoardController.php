<?php

namespace App\Domain\Fleet\Schedule;

use App\Domain\Fleet\Enums\CrewRole;
use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Planning\Models\DistributionPlan;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** `GET /schedule-board` (FR-024..024b): read-only, all four web roles (`request:view`). */
class ScheduleBoardController extends Controller
{
    public function __construct(private readonly ScheduleBoard $board) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermission('request:view'), 403);

        $filters = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'view' => ['nullable', Rule::in(['day', 'week'])],
            'resource' => ['nullable', Rule::in(['vehicle', 'crew', 'both'])],
            'vehicleType' => ['nullable', 'string', 'max:40'],
            'ownership' => ['nullable', Rule::enum(VehicleOwnership::class)],
            'depotId' => ['nullable', 'uuid'],
            'readiness' => ['nullable', Rule::in(['ready', 'not_ready', 'blocked'])],
            'crewRole' => ['nullable', Rule::in([CrewRole::Driver->value, CrewRole::Helper->value])],
        ]);

        $days = CarbonImmutable::parse($filters['from'])->diffInDays(CarbonImmutable::parse($filters['to'])) + 1;
        if ($days > ScheduleBoard::MAX_DAYS) {
            throw ScheduleProblem::rangeTooLarge(ScheduleBoard::MAX_DAYS);
        }

        // SEC-04 (D-S7-9): viewers who do not build plans never see other plans' trip and plan codes.
        $redact = ! $request->user()->can('create', DistributionPlan::class);
        $board = $this->board->build($filters, $redact);

        return response()->json(['data' => [
            'from' => $filters['from'],
            'to' => $filters['to'],
            'view' => $filters['view'] ?? 'week',
            'resource' => $filters['resource'] ?? 'both',
            'rows' => $board['rows'],
            'clashes' => $board['clashes'],
        ], 'meta' => ['truncated' => $board['truncated'], 'maxRows' => ScheduleBoard::MAX_ROWS]]);
    }
}
