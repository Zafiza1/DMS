<?php

namespace App\Domain\Fleet\Http\Resources;

use App\Domain\Fleet\Vehicles\Support\DocumentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    /** Vehicle document columns by document type (API-SPEC 5.4). */
    public const DOCUMENTS = ['stnk' => ['stnk_no', 'stnk_expires_on'], 'kir' => ['kir_no', 'kir_expires_on'], 'insurance' => ['insurance_policy_no', 'insurance_expires_on']];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plateNo' => $this->plate_no,
            'type' => $this->type,
            'ownership' => $this->ownership->value,
            'capacityWeightKg' => $this->capacity_weight_kg,
            'capacityVolumeM3' => $this->capacity_volume_m3,
            'capacityDeckAreaM2' => $this->capacity_deck_area_m2,
            // FR-020b: the UI shows "Kapasitas belum lengkap" while any dimension is empty.
            'capacityComplete' => $this->capacity_weight_kg !== null && $this->capacity_volume_m3 !== null && $this->capacity_deck_area_m2 !== null,
            'capacityDims' => $this->capacity_dims,
            'equipment' => $this->equipment ?? [],
            'eligibleCargo' => $this->eligible_cargo ?? [],
            'status' => $this->status->value,
            'brand' => $this->brand,
            'model' => $this->model,
            'year' => $this->year,
            'colour' => $this->colour,
            'chassisNo' => $this->chassis_no,
            'engineNo' => $this->engine_no,
            'fuelType' => $this->fuel_type,
            'kmPerLiter' => $this->km_per_liter,
            'odometerKm' => $this->odometer_km,
            'odometerReadOn' => $this->odometer_read_on?->toDateString(),
            'requiredLicenseClass' => $this->required_license_class,
            'homeDepotId' => $this->home_depot_id,
            'gpsDeviceId' => $this->gps_device_id,
            'taxDueOn' => $this->tax_due_on?->toDateString(),
            'vendorName' => $this->vendor_name,
            'contractNo' => $this->contract_no,
            'contractFrom' => $this->contract_from?->toDateString(),
            'contractTo' => $this->contract_to?->toDateString(),
            'documents' => $this->documents(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** @return list<array<string, mixed>> */
    protected function documents(): array
    {
        $window = DocumentStatus::windowDays();
        $out = [];
        foreach (self::DOCUMENTS as $type => [$noColumn, $dateColumn]) {
            $out[] = ['type' => $type, 'no' => $this->{$noColumn}, 'expiresOn' => $this->{$dateColumn}?->toDateString()]
                + DocumentStatus::of($this->{$dateColumn}, $window)
                + ['attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->where('kind.value', $type)->map(fn ($a) => [
                    'id' => $a->id, 'kind' => $a->kind->value, 'name' => $a->original_name, 'mime' => $a->mime, 'sizeBytes' => $a->size_bytes,
                ])->values()->all(), [])];
        }

        return $out;
    }
}
