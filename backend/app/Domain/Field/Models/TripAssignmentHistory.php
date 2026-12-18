<?php

namespace App\Domain\Field\Models;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\TripAssignmentHistoryFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Past assignments (DATABASE-SCHEMA 8.6): lets the API answer TRIP_NOT_ASSIGNED (own past assignment) versus
 * TRIP_NOT_FOUND (anyone else). Written by the planning service when someone leaves trip_crew or trips.driver_id
 * changes; never from request input, so nothing is mass-assignable.
 */
class TripAssignmentHistory extends Model
{
    /** @use HasFactory<TripAssignmentHistoryFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    protected $table = 'trip_assignment_history';

    public $timestamps = false;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'removed_at' => 'datetime',
            'removed_in_plan_version' => 'integer',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected static function newFactory(): TripAssignmentHistoryFactory
    {
        return TripAssignmentHistoryFactory::new();
    }
}
