<?php

namespace App\Domain\Readiness\Services;

use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Planning\Models\Trip;
use App\Domain\Requests\Enums\CargoClass;
use App\Domain\Requests\Models\RequestItem;

/**
 * Cargo classes a trip carries (CR-10, OQ-9): from the planned lines of its live jobs. A line without a class is
 * `general`. A trip needs a loading check when any class is not general or fragile.
 */
class TripCargo
{
    /** Classes that do not need a loading check (FR-025a, CR-10). */
    private const NO_CHECK = [CargoClass::General->value, CargoClass::Fragile->value];

    /** @return list<string> distinct cargo class values, sorted */
    public function classes(Trip $trip): array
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
                    $qtyByItem[$itemId] = true;
                }
            }
        }
        if ($qtyByItem === []) {
            return [];
        }

        $classes = RequestItem::query()->whereIn('id', array_keys($qtyByItem))->pluck('cargo_class')
            ->map(fn ($class) => $class ?? CargoClass::General->value)->unique()->sort()->values()->all();

        return array_values($classes);
    }

    public function requiresLoadingCheck(Trip $trip): bool
    {
        return array_diff($this->classes($trip), self::NO_CHECK) !== [];
    }
}
