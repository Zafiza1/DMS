<?php

namespace App\Domain\Planning\Http\Queries;

use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Shipment;
use App\Domain\Planning\Models\Trip;
use Illuminate\Support\Collection;

/** What each listed plan carries: trips, their dates and vehicles, and the number of requests. Two queries per page. */
final class PlanListSummary
{
    /** @param  Collection<int, DistributionPlan>  $plans */
    public static function attach(Collection $plans): void
    {
        $ids = $plans->pluck('id');
        $trips = Trip::query()->whereIn('plan_id', $ids)->where('status', '!=', 'cancelled')
            ->with('vehicle:id,plate_no')->orderBy('trip_date')->orderBy('code')
            ->get(['id', 'plan_id', 'vehicle_id', 'trip_date', 'code'])->groupBy('plan_id');
        $requests = Shipment::query()->whereIn('plan_id', $ids)->where('status', '!=', 'cancelled')
            ->get(['plan_id', 'distribution_request_id'])->groupBy('plan_id');

        foreach ($plans as $plan) {
            $own = $trips->get($plan->id, collect());
            $plan->list_summary = [
                'trips' => $own->count(),
                'requests' => $requests->get($plan->id, collect())->unique('distribution_request_id')->count(),
                'firstDate' => $own->first()?->trip_date->toDateString(),
                'lastDate' => $own->last()?->trip_date->toDateString(),
                'vehicles' => $own->map(fn (Trip $t) => $t->vehicle?->plate_no)->filter()->unique()->values()->all(),
            ];
        }
    }
}
