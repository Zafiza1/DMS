<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Requests\Enums\CargoClass;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'plate_no', 'type', 'ownership', 'capacity_weight_kg', 'capacity_volume_m3',
        'capacity_dims', 'equipment', 'eligible_cargo', 'status',
    ];

    protected function casts(): array
    {
        return [
            'ownership' => VehicleOwnership::class,
            'status' => VehicleStatus::class,
            'capacity_weight_kg' => 'decimal:2',
            'capacity_volume_m3' => 'decimal:3',
            'capacity_dims' => 'array',
            'equipment' => 'array',
            'eligible_cargo' => 'array',
        ];
    }

    /** Whether this vehicle is registered to carry the given cargo class (hard constraint input, FR-013). */
    public function canCarry(CargoClass $cargoClass): bool
    {
        return in_array($cargoClass->value, $this->eligible_cargo ?? [], true);
    }

    protected static function newFactory(): VehicleFactory
    {
        return VehicleFactory::new();
    }
}
