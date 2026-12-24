<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Readiness\Models\TripLoadingCheck;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\RequestItem;
use App\Models\User;

/**
 * Cargo classes a trip carries (CR-10, OQ-9): from the planned lines of its live jobs. A line without a class is
 * `general`. A trip needs a loading check when any class is not general or fragile, unless whoever submitted the plan
 * is exempt (`readiness:needs-approval` cleared, or Super Admin). A check already recorded as not ok keeps counting.
 */
class TripCargo
{
    /** Classes that do not need a loading check (FR-025a, CR-10). */
    private const NO_CHECK = [CargoClass::General->value, CargoClass::Fragile->value];

    /** @return array<string, float> planned quantity per request item id over the live jobs of the trip */
    public function plannedQuantities(Trip $trip): array
    {
        $qtyByItem = [];
        foreach ($trip->jobs()->with('shipment')->get() as $job) {
            if ($job->status === TripJobStatus::Cancelled || $job->shipment === null || $job->shipment->status === ShipmentStatus::Cancelled) {
                continue;
            }
            foreach ($job->shipment->planned_qty ?? [] as $line) {
                $itemId = is_array($line) ? ($line['request_item_id'] ?? null) : null;
                $qty = is_array($line) ? ($line['qty'] ?? null) : null;
                if (is_string($itemId) && is_numeric($qty) && $qty > 0) {
                    $qtyByItem[$itemId] = ($qtyByItem[$itemId] ?? 0.0) + (float) $qty;
                }
            }
        }

        return $qtyByItem;
    }

    /** @return list<string> distinct cargo class values, sorted */
    public function classes(Trip $trip): array
    {
        $qtyByItem = $this->plannedQuantities($trip);
        if ($qtyByItem === []) {
            return [];
        }

        $classes = RequestItem::query()->whereIn('id', array_keys($qtyByItem))->pluck('cargo_class')
            ->map(fn ($class) => $class ?? CargoClass::General->value)->unique()->sort()->values()->all();

        return array_values($classes);
    }

    public function requiresLoadingCheck(Trip $trip): bool
    {
        if (array_diff($this->classes($trip), self::NO_CHECK) === []) {
            return false;
        }

        return $this->submitterNeedsApproval($trip)
            || TripLoadingCheck::query()->where('trip_id', $trip->id)->where('result', '!=', 'ok')->exists();
    }

    private function submitterNeedsApproval(Trip $trip): bool
    {
        $submitter = User::query()->find($trip->plan?->submitted_by ?? $trip->plan?->created_by);

        return $submitter === null || $submitter->needsReadinessApproval();
    }
}
