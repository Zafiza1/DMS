<?php

namespace App\Domain\Planning\Monitoring;

use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\StopRole;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripJob;
use App\Domain\Planning\Models\TripStop;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/**
 * KPI values for a period (`GET /reports/kpis`, FR-061 first cut): request intake, delivery results, On-Time
 * Delivery / On-Time Pickup, vehicle utilisation and a daily series. Requests count by `created_at`, trips and their
 * stops and jobs by `trip_date`; draft and cancelled trips are left out. Rates are null when nothing was measured.
 */
class KpiReport
{
    public const MAX_DAYS = 366;

    /** @return array<string, mixed> */
    public function build(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $fromDay = $from->startOfDay();
        $toDay = $to->endOfDay();
        $days = (int) $fromDay->diffInDays($to->startOfDay()) + 1;

        $requests = DistributionRequest::query()->whereBetween('distribution_requests.created_at', [BusinessDay::start($fromDay), BusinessDay::end($toDay)]);
        $byStatus = array_fill_keys(array_map(fn (RequestStatus $s) => $s->value, RequestStatus::cases()), 0);
        foreach ((clone $requests)->toBase()->select('status')->selectRaw('COUNT(*) AS n')->groupBy('status')->get() as $row) {
            $byStatus[$row->status] = (int) $row->n;
        }
        $byPriority = array_fill_keys(array_map(fn (RequestPriority $p) => $p->value, RequestPriority::cases()), 0);
        foreach ((clone $requests)->toBase()->select('priority')->selectRaw('COUNT(*) AS n')->groupBy('priority')->get() as $row) {
            if ($row->priority !== null) {
                $byPriority[$row->priority] = (int) $row->n;
            }
        }
        $byType = [];
        foreach ((clone $requests)->toBase()
            ->join('request_types', 'request_types.id', '=', 'distribution_requests.request_type_id')
            ->select('request_types.code')->selectRaw('COUNT(*) AS n')->groupBy('request_types.code')->orderBy('request_types.code')->get() as $row) {
            $byType[$row->code] = (int) $row->n;
        }

        $tripIds = Trip::query()
            ->whereDate('trip_date', '>=', $fromDay->toDateString())
            ->whereDate('trip_date', '<=', $toDay->toDateString())
            ->whereNotIn('status', [TripStatus::Draft->value, TripStatus::Cancelled->value]);

        $tripsByStatus = [];
        foreach ((clone $tripIds)->toBase()->select('status')->selectRaw('COUNT(*) AS n')->groupBy('status')->get() as $row) {
            $tripsByStatus[$row->status] = (int) $row->n;
        }

        $jobs = TripJob::query()->whereIn('trip_id', (clone $tripIds)->select('id'));
        $jobCounts = [];
        foreach ((clone $jobs)->toBase()->select('status')->selectRaw('COUNT(*) AS n')->groupBy('status')->get() as $row) {
            $jobCounts[$row->status] = (int) $row->n;
        }
        $done = $this->sum($jobCounts, TripMonitor::JOB_DONE);
        $problem = $this->sum($jobCounts, TripMonitor::JOB_PROBLEM);

        $activeVehicles = Vehicle::query()->where('status', '!=', VehicleStatus::Retired->value)->count();
        $vehicleDays = (clone $tripIds)->toBase()->distinct()->select(['vehicle_id', 'trip_date'])->get()->count();

        return [
            'period' => ['from' => $fromDay->toDateString(), 'to' => $to->toDateString(), 'days' => $days],
            'requests' => [
                'total' => array_sum($byStatus),
                'byStatus' => $byStatus,
                'byPriority' => $byPriority,
                'byType' => $byType,
            ],
            'trips' => ['total' => array_sum($tripsByStatus), 'byStatus' => $tripsByStatus],
            'jobs' => [
                'total' => array_sum($jobCounts),
                'done' => $done,
                'problem' => $problem,
                'byStatus' => $jobCounts,
                'successRate' => $this->rate($done, $done + $problem),
            ],
            'onTimeDelivery' => $this->onTime($tripIds, StopRole::Delivery),
            'onTimePickup' => $this->onTime($tripIds, StopRole::Pickup),
            'utilisation' => [
                'activeVehicles' => $activeVehicles,
                'vehicleDaysUsed' => $vehicleDays,
                'rate' => $this->rate($vehicleDays, $activeVehicles * $days),
            ],
            'fleetNow' => $this->fleetNow(),
            'daily' => $this->daily($fromDay, $toDay, $tripIds),
        ];
    }

    /**
     * Stops of the role reached no later than planned (FR-061 OTD/OTP; no grace period).
     *
     * @return array{measured: int, onTime: int, rate: float|null}
     */
    private function onTime($tripIds, StopRole $role): array
    {
        $stops = TripStop::query()
            ->whereIn('trip_id', (clone $tripIds)->select('id'))
            ->where('role', $role->value)
            ->whereNotNull('arrived_at')
            ->whereNotNull('planned_arrival_at');
        $measured = (clone $stops)->count();
        $onTime = (clone $stops)->whereColumn('arrived_at', '<=', 'planned_arrival_at')->count();

        return ['measured' => $measured, 'onTime' => $onTime, 'rate' => $this->rate($onTime, $measured)];
    }

    /** @return array<string, int> */
    private function fleetNow(): array
    {
        $counts = array_fill_keys(array_map(fn (VehicleStatus $s) => $s->value, VehicleStatus::cases()), 0);
        foreach (Vehicle::query()->toBase()->select('status')->selectRaw('COUNT(*) AS n')->groupBy('status')->get() as $row) {
            $counts[$row->status] = (int) $row->n;
        }

        return $counts;
    }

    /**
     * Requests created, trips run and jobs done per day. Grouped in PHP so SQLite and PostgreSQL agree.
     *
     * @return list<array{date: string, requests: int, trips: int, jobsDone: int}>
     */
    private function daily(CarbonImmutable $fromDay, CarbonImmutable $toDay, $tripIds): array
    {
        $series = [];
        foreach (CarbonPeriod::create($fromDay, $toDay->startOfDay()) as $date) {
            $series[$date->toDateString()] = ['date' => $date->toDateString(), 'requests' => 0, 'trips' => 0, 'jobsDone' => 0];
        }

        DistributionRequest::query()->whereBetween('created_at', [BusinessDay::start($fromDay), BusinessDay::end($toDay)])->toBase()->pluck('created_at')
            ->each(function ($at) use (&$series): void {
                $key = BusinessDay::dateOf($at);
                if (isset($series[$key])) {
                    $series[$key]['requests']++;
                }
            });
        (clone $tripIds)->toBase()->pluck('trip_date')->each(function ($date) use (&$series): void {
            $key = CarbonImmutable::parse($date)->toDateString();
            if (isset($series[$key])) {
                $series[$key]['trips']++;
            }
        });
        TripJob::query()->whereIn('status', array_map(fn ($s) => $s->value, TripMonitor::JOB_DONE))
            ->whereBetween('completed_at', [BusinessDay::start($fromDay), BusinessDay::end($toDay)])->toBase()->pluck('completed_at')
            ->each(function ($at) use (&$series): void {
                $key = BusinessDay::dateOf($at);
                if (isset($series[$key])) {
                    $series[$key]['jobsDone']++;
                }
            });

        return array_values($series);
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<\BackedEnum>  $statuses
     */
    private function sum(array $counts, array $statuses): int
    {
        return array_sum(array_map(fn (\BackedEnum $s) => $counts[$s->value] ?? 0, $statuses));
    }

    private function rate(int $part, int $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }
}
