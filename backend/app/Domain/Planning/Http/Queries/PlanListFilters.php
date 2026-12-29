<?php

namespace App\Domain\Planning\Http\Queries;

use App\Domain\Planning\Enums\PlanStatus;
use App\Support\Language\Language;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * GET /plans filters (FR-012b), ANDed: `status` (comma list), `dateFrom`/`dateTo` (a trip date in range), `vehicleId`,
 * `driverId` (crew member driving a trip), `builderId` (created by), `q` (plan code, request code, business reference).
 */
final class PlanListFilters
{
    /** @return array<string, mixed> */
    public static function validated(Request $request): array
    {
        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'vehicleId' => ['nullable', 'uuid'],
            'driverId' => ['nullable', 'uuid'],
            'builderId' => ['nullable', 'uuid'],
            'q' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        if (isset($filters['status'])) {
            $statuses = array_values(array_filter(array_map('trim', explode(',', $filters['status'])), fn ($v) => $v !== ''));
            $unknown = array_diff($statuses, array_column(PlanStatus::cases(), 'value'));
            if ($statuses === [] || $unknown !== []) {
                throw ValidationException::withMessages(['status' => [Language::pick('Status rencana tidak dikenal.', 'Unknown plan status.')]]);
            }
            $filters['status'] = $statuses;
        }

        return $filters;
    }

    /** @param  array<string, mixed>  $f  output of validated() */
    public static function apply(Builder $query, array $f): Builder
    {
        return $query
            ->when(isset($f['status']), fn ($q) => $q->whereIn('status', $f['status']))
            // Both bounds apply to the same trip: a plan with trips on 10 and 25 Dec is not in 12..20 Dec.
            ->when(isset($f['dateFrom']) || isset($f['dateTo']), fn ($q) => $q->whereHas('trips', fn ($t) => $t
                ->when(isset($f['dateFrom']), fn ($t) => $t->whereDate('trip_date', '>=', $f['dateFrom']))
                ->when(isset($f['dateTo']), fn ($t) => $t->whereDate('trip_date', '<=', $f['dateTo']))))
            ->when(isset($f['vehicleId']), fn ($q) => $q->whereHas('trips', fn ($t) => $t->where('vehicle_id', $f['vehicleId'])))
            ->when(isset($f['driverId']), fn ($q) => $q->whereHas('trips.crew', fn ($c) => $c->where('crew_member_id', $f['driverId'])->where('role', 'driver')))
            ->when(isset($f['builderId']), fn ($q) => $q->where('created_by', $f['builderId']))
            ->when(isset($f['q']), function ($q) use ($f) {
                $needle = '%'.strtr(mb_strtolower($f['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $q->where(fn ($w) => $w
                    ->whereRaw("LOWER(distribution_plans.code) LIKE ? ESCAPE '!'", [$needle])
                    ->orWhereHas('shipments.request', fn ($r) => $r
                        ->whereRaw("LOWER(distribution_requests.code) LIKE ? ESCAPE '!'", [$needle])
                        ->orWhereRaw("LOWER(distribution_requests.business_ref_no) LIKE ? ESCAPE '!'", [$needle])));
            });
    }
}
