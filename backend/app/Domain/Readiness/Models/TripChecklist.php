<?php

namespace App\Domain\Readiness\Models;

use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Submitted pre-trip checklist, one per trip and vehicle (DATABASE-SCHEMA 9.2; the unique key is
 * CHECKLIST_ALREADY_SUBMITTED). The submitter, server time, event link and the failed flags are derived by the
 * submit service in one transaction with the vehicle block and notification, so they are guarded (forceFill).
 */
class TripChecklist extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    protected $fillable = ['trip_id', 'vehicle_id', 'client_at'];

    protected function casts(): array
    {
        return [
            'client_at' => 'datetime',
            'received_at' => 'datetime',
            'has_failed_critical' => 'boolean',
            'has_failed_noncritical' => 'boolean',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function results(): HasMany
    {
        return $this->hasMany(TripChecklistResult::class);
    }
}
