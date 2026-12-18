<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\TripJobStatus;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\Concerns\StoresDateTimesInUtc;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A shipment executed on a trip; carries the per-job status (FR-043). */
class TripJob extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    protected $fillable = ['trip_id', 'shipment_id', 'distribution_request_id', 'seq', 'status', 'result_note', 'completed_at'];

    protected function casts(): array
    {
        return [
            'status' => TripJobStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }
}
