<?php

namespace App\Domain\Readiness\Models;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Crew check-in for a trip (DATABASE-SCHEMA 9.3). UNIQUE(trip_id, crew_member_id) makes a second check-in a no-op.
 * The recorder, on-behalf flag and server time come from the authenticated context, never from input (guarded).
 */
class TripCheckIn extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    protected $fillable = ['trip_id', 'crew_member_id', 'client_at'];

    protected function casts(): array
    {
        return [
            'on_behalf' => 'boolean',
            'client_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function crewMember(): BelongsTo
    {
        return $this->belongsTo(CrewMember::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
