<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\PlanStatus;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\DistributionPlanFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Distribution Plan (DP): how validated requests are executed — shipments, trips, resources (FR-012). */
class DistributionPlan extends Model
{
    /** @use HasFactory<DistributionPlanFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    protected $fillable = [
        'code', 'status', 'version', 'notes', 'created_by',
        'submitted_by', 'submitted_at', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlanStatus::class,
            'version' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    /** Active plans are immutable; they change only through approved change requests (APR-0005 D-01). */
    public function isEditable(): bool
    {
        return $this->status === PlanStatus::Draft;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'plan_id')->orderBy('seq');
    }

    public function loadingDocuments(): HasMany
    {
        return $this->hasMany(TripLoadingDocument::class, 'plan_id')->orderBy('created_at');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'plan_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PlanVersion::class, 'plan_id')->orderBy('version');
    }

    public function changeRequests(): HasMany
    {
        return $this->hasMany(PlanChangeRequest::class, 'plan_id')->latest('requested_at');
    }

    protected static function newFactory(): DistributionPlanFactory
    {
        return DistributionPlanFactory::new();
    }
}
