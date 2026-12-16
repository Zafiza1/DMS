<?php

namespace App\Domain\Fleet\Vehicles\Http\Resources;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use Illuminate\Http\Request;

/** Vehicle detail grouped as identity, documents, capacity, ownership, history (API-SPEC 5.4, FR-020a). */
class VehicleDetailResource extends VehicleResource
{
    public function toArray(Request $request): array
    {
        $flat = parent::toArray($request);
        // SEC-04: viewers who cannot build plans do not get trip codes (same rule as availability).
        $redact = ! $request->user()?->can('create', DistributionPlan::class);

        return $flat + [
            'identity' => [
                'plateNo' => $this->plate_no, 'type' => $this->type, 'brand' => $this->brand, 'model' => $this->model, 'year' => $this->year,
                'colour' => $this->colour, 'chassisNo' => $this->chassis_no, 'engineNo' => $this->engine_no, 'fuelType' => $this->fuel_type,
            ],
            'capacity' => ['weightKg' => $this->capacity_weight_kg, 'volumeM3' => $this->capacity_volume_m3, 'deckAreaM2' => $this->capacity_deck_area_m2, 'dims' => $this->capacity_dims],
            'activeBlocks' => $this->blocks()->active()->orderBy('starts_at')->orderBy('id')->get()->map(fn ($b) => [
                'id' => $b->id, 'type' => $b->block_type->value, 'startsAt' => $b->starts_at?->toIso8601String(), 'endsAt' => $b->ends_at?->toIso8601String(), 'reason' => $b->reason,
            ])->all(),
            'history' => [
                'trips' => Trip::query()->where('vehicle_id', $this->id)->orderByDesc('trip_date')->orderByDesc('id')->limit(20)->get(['id', 'code', 'trip_date', 'status'])
                    ->map(fn (Trip $t) => ['id' => $redact ? null : $t->id, 'code' => $redact ? null : $t->code, 'tripDate' => $t->trip_date?->toDateString(), 'status' => $t->status->value])->all(),
                'statusChanges' => AuditLog::query()->where('entity_type', $this->resource->getMorphClass())->where('entity_id', $this->id)
                    ->whereIn('action', ['vehicle.status_changed', 'vehicle.downtime_created', 'vehicle.maintenance_created', 'vehicle.downtime_cleared'])
                    ->orderByDesc('created_at')->orderByDesc('id')->limit(20)->get()
                    ->map(fn (AuditLog $a) => ['action' => $a->action, 'from' => $a->before['status'] ?? null, 'to' => $a->after['status'] ?? null, 'note' => $a->after['note'] ?? ($a->after['reason'] ?? null), 'at' => $a->created_at?->toIso8601String(), 'byUserId' => $a->actor_user_id])->all(),
            ],
            'warningWindowDays' => DocumentStatus::windowDays(),
        ];
    }
}
