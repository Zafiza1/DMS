<?php

namespace App\Domain\Fleet\Vehicles\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use App\Domain\Planning\Models\Trip;
use App\Support\BusinessDay;

/**
 * Document expiry edits (SOD-16): audited with old and new value, and the Manager is told when the vehicle has a live
 * trip in the next 7 days (`EXPIRY_EDIT_NEAR_TRIP`, API-SPEC 4a).
 */
class VehicleExpiryService
{
    public const FIELDS = ['stnk_expires_on', 'kir_expires_on', 'insurance_expires_on'];

    public const NEAR_TRIP_DAYS = 7;

    public function __construct(private readonly VehicleNotifier $notifier) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     * @return array<string, array{old: ?string, new: ?string}> changed expiry fields only
     */
    public function changes(Vehicle $vehicle, array $data): array
    {
        $changes = [];
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $old = $vehicle->{$field}?->toDateString();
            $new = $data[$field] === null ? null : (string) $data[$field];
            if ($old !== $new) {
                $changes[$field] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }

    /** @param  array<string, array{old: ?string, new: ?string}>  $changes */
    public function record(Vehicle $vehicle, array $changes): void
    {
        if ($changes === []) {
            return;
        }
        $near = $this->hasTripWithin($vehicle);
        AuditLogger::record('vehicle.expiry_edited', $vehicle,
            array_map(fn ($c) => $c['old'], $changes), array_map(fn ($c) => $c['new'], $changes) + ['near_trip' => $near]);

        if ($near) {
            $this->notifier->notifyManagers('EXPIRY_EDIT_NEAR_TRIP', [
                'vehicle_id' => $vehicle->id, 'plate_no' => $vehicle->plate_no, 'fields' => array_keys($changes),
            ]);
        }
    }

    public function hasTripWithin(Vehicle $vehicle): bool
    {
        return Trip::query()
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', '>=', BusinessDay::today()->toDateString())
            ->whereDate('trip_date', '<=', BusinessDay::today()->addDays(self::NEAR_TRIP_DAYS)->toDateString())
            ->whereNotIn('status', [TripStatus::Cancelled->value, TripStatus::Closed->value])
            ->whereHas('plan', fn ($q) => $q->whereIn('status', [PlanStatus::Draft->value, PlanStatus::PendingApproval->value, PlanStatus::Active->value]))
            ->exists();
    }
}
