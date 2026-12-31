<?php

namespace App\Domain\Planning\Monitoring;

use App\Domain\Planning\Models\DistributionPlan;
use App\Http\Controllers\Controller;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** `GET /trips?date=` (SECURITY-PLAN ST-01 row): the day's trips with progress, for the four web roles (`plan:view`). */
class TripMonitorController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly TripMonitor $monitor) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', DistributionPlan::class);

        $filters = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $day = isset($filters['date']) ? CarbonImmutable::parse($filters['date']) : BusinessDay::today();

        $result = $this->monitor->forDay($day);

        return response()->json([
            'data' => $result['trips'],
            'meta' => [
                'date' => $day->toDateString(),
                'counts' => $result['counts'],
                'truncated' => $result['truncated'],
                'maxTrips' => TripMonitor::MAX_TRIPS,
                'generatedAt' => now()->toIso8601String(),
            ],
        ]);
    }
}
