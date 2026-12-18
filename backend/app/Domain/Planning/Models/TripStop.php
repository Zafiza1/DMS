<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\StopRole;
use App\Domain\Requests\Models\RequestLocation;
use App\Models\Concerns\StoresDateTimesInUtc;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripStop extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    protected $fillable = ['trip_id', 'seq', 'request_location_id', 'role', 'label', 'planned_arrival_at', 'arrived_at', 'departed_at'];

    protected function casts(): array
    {
        return [
            'role' => StopRole::class,
            'planned_arrival_at' => 'datetime',
            'arrived_at' => 'datetime',
            'departed_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(RequestLocation::class, 'request_location_id');
    }
}
