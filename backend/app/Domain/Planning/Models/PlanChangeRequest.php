<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\PlanChangeKind;
use App\Domain\Planning\Enums\PlanChangeSource;
use App\Domain\Planning\Enums\PlanChangeStatus;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Controlled change to an active plan (SOP #9, FR-017); approved by the Distribution Manager only. */
class PlanChangeRequest extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    protected $fillable = [
        'plan_id', 'shipment_id', 'trip_id', 'kind', 'source', 'reason', 'proposed_change',
        'requested_by', 'requested_at', 'status', 'decided_by', 'decided_at', 'decision_note',
        'resulting_plan_version',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PlanChangeKind::class,
            'source' => PlanChangeSource::class,
            'status' => PlanChangeStatus::class,
            'proposed_change' => 'array',
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DistributionPlan::class, 'plan_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
