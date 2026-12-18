<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\VehicleBlockOrigin;
use App\Domain\Fleet\Enums\VehicleBlockType;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\VehicleBlockFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Date-scoped maintenance or downtime of a vehicle (DATABASE-SCHEMA 5.2). `ends_at` is exclusive, NULL = open
 * until cleared. Active = `cleared_at IS NULL`. The global `vehicles.status` is never changed by a block.
 * Origin and clearing fields are set by the service layer (T-064), not mass assignable from requests.
 */
class VehicleBlock extends Model
{
    /** @use HasFactory<VehicleBlockFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    protected $fillable = ['vehicle_id', 'block_type', 'starts_at', 'ends_at', 'reason', 'origin', 'trip_checklist_id', 'created_by'];

    protected function casts(): array
    {
        return [
            'block_type' => VehicleBlockType::class,
            'origin' => VehicleBlockOrigin::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cleared_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function clearer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cleared_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('cleared_at');
    }

    /** Blocks active over the trip interval [from, to): starts_at < to AND (ends_at IS NULL OR ends_at > from). */
    public function scopeOverlapping(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $query->whereNull('cleared_at')
            ->where('starts_at', '<', $to)
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $from));
    }

    protected static function newFactory(): VehicleBlockFactory
    {
        return VehicleBlockFactory::new();
    }
}
