<?php

namespace App\Domain\Readiness\Models;

use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Loading check of a trip (DATABASE-SCHEMA 9.4), one per trip (a re-record updates the row; every change is audited).
 * `checked_by` must not be a builder of the plan (SOD-05, a service rule that crosses tables), so the checker, time
 * and plan link are guarded and written by the service.
 */
class TripLoadingCheck extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    public const RESULTS = ['ok', 'not_ok'];

    protected $fillable = ['trip_id', 'result', 'note'];

    protected function casts(): array
    {
        return ['checked_at' => 'datetime'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DistributionPlan::class, 'plan_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
