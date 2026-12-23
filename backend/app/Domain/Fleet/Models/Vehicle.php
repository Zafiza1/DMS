<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\VehicleOwnership;
use App\Domain\Fleet\Enums\VehicleStatus;
use App\Domain\Fleet\Http\Resources\VehicleResource;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Enums\CargoClass;
use App\Models\User;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'plate_no', 'type', 'ownership', 'capacity_weight_kg', 'capacity_volume_m3',
        'capacity_dims', 'capacity_deck_area_m2', 'equipment', 'eligible_cargo', 'status',
        'brand', 'model', 'year', 'colour', 'chassis_no', 'engine_no', 'stnk_no', 'kir_no', 'insurance_policy_no',
        'stnk_expires_on', 'kir_expires_on', 'insurance_expires_on', 'tax_due_on', 'fuel_type', 'km_per_liter', 'odometer_km',
        'odometer_read_on', 'required_license_class', 'home_depot_id', 'gps_device_id', 'vendor_name', 'contract_no',
        'contract_from', 'contract_to', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'ownership' => VehicleOwnership::class,
            'status' => VehicleStatus::class,
            'capacity_weight_kg' => 'decimal:2',
            'capacity_volume_m3' => 'decimal:3',
            'capacity_deck_area_m2' => 'decimal:2',
            'capacity_dims' => 'array',
            'equipment' => 'array',
            'eligible_cargo' => 'array',
            'km_per_liter' => 'decimal:2',
            'year' => 'integer',
            'odometer_km' => 'integer',
            'stnk_expires_on' => 'date',
            'kir_expires_on' => 'date',
            'insurance_expires_on' => 'date',
            'tax_due_on' => 'date',
            'odometer_read_on' => 'date',
            'contract_from' => 'date',
            'contract_to' => 'date',
        ];
    }

    /** Whether this vehicle is registered to carry the given cargo class (hard constraint input, FR-013). */
    public function canCarry(CargoClass $cargoClass): bool
    {
        return in_array($cargoClass->value, $this->eligible_cargo ?? [], true);
    }

    public function homeDepot(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'home_depot_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(VehicleBlock::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VehicleAttachment::class);
    }

    /**
     * Readiness filter shared by `GET /vehicles` and the schedule board (FR-020, FR-024b): `blocked` = retired or an
     * active block; `not_ready` = not blocked but a document (STNK, KIR, insurance) expired before `$today`;
     * `ready` = neither. A document without an expiry date never makes a vehicle not ready.
     *
     * @param  Builder<Vehicle>  $query
     * @return Builder<Vehicle>
     */
    public function scopeReadiness(Builder $query, string $state, string $today): Builder
    {
        $expiryColumns = array_column(array_values(VehicleResource::DOCUMENTS), 1);
        $hasExpired = fn (Builder $q) => $q->where(fn ($w) => collect($expiryColumns)->each(fn ($c) => $w->orWhere($c, '<', $today)));
        $notBlocked = fn (Builder $q) => $q->where('status', '!=', VehicleStatus::Retired->value)->whereDoesntHave('blocks', fn ($b) => $b->active());

        return match ($state) {
            'blocked' => $query->where(fn ($w) => $w->where('status', VehicleStatus::Retired->value)->orWhereHas('blocks', fn ($b) => $b->active())),
            'not_ready' => $notBlocked($query)->where($hasExpired),
            'ready' => $notBlocked($query)->where(fn ($w) => collect($expiryColumns)->each(fn ($c) => $w->where(fn ($x) => $x->whereNull($c)->orWhere($c, '>=', $today)))),
            default => $query,
        };
    }

    protected static function booted(): void
    {
        // The DB cascade only removes attachment rows; the files on the private disk go here (T-040 QA review).
        static::deleting(function (Vehicle $vehicle) {
            $paths = $vehicle->attachments()->pluck('file_path');
            DB::afterCommit(fn () => $paths->each(fn ($path) => Storage::disk(VehicleAttachment::DISK)->delete($path)));
        });
    }

    protected static function newFactory(): VehicleFactory
    {
        return VehicleFactory::new();
    }
}
