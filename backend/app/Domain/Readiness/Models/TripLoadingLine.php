<?php

namespace App\Domain\Readiness\Models;

use App\Domain\Requests\Models\DistributionRequest;
use App\Models\Concerns\StoresDateTimesInUtc;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stock and loaded quantity of one request line on one trip. Written by `TripLoadingService` only. */
class TripLoadingLine extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = ['plan_id', 'trip_code', 'request_item_id', 'location_id'];

    protected function casts(): array
    {
        return ['available_qty' => 'float', 'loaded_qty' => 'float', 'stock_checked_at' => 'datetime', 'loaded_at' => 'datetime'];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'purchase_request_id');
    }
}
