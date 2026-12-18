<?php

namespace App\Domain\Planning\Models;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Enums\TripStatus;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One vehicle journey with crew, schedule, ordered stops and jobs; status independent of job statuses (FR-043). */
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    protected $fillable = [
        'code', 'plan_id', 'vehicle_id', 'driver_id', 'status', 'trip_date', 'shift',
        'scheduled_depart_at', 'planned_arrival_at', 'planned_return_at',
        'actual_depart_at', 'actual_return_at', 'version',
    ];

    protected function casts(): array
    {
        return [
            'status' => TripStatus::class,
            'trip_date' => 'date',
            'scheduled_depart_at' => 'datetime',
            'planned_arrival_at' => 'datetime',
            'planned_return_at' => 'datetime',
            'actual_depart_at' => 'datetime',
            'actual_return_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DistributionPlan::class, 'plan_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(TripJob::class)->orderBy('seq');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(TripStop::class)->orderBy('seq');
    }

    public function crew(): HasMany
    {
        return $this->hasMany(TripCrew::class);
    }

    protected static function newFactory(): TripFactory
    {
        return TripFactory::new();
    }
}
