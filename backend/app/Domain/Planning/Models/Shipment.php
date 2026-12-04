<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\ShipmentStatus;
use App\Domain\Requests\Models\DistributionRequest;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Split unit of one request (FR-016): one request may have many shipments.
 * `planned_qty` / `actual_qty` hold [{request_item_id, qty}] per request line.
 */
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['code', 'plan_id', 'distribution_request_id', 'seq', 'planned_qty', 'actual_qty', 'status'];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'planned_qty' => 'array',
            'actual_qty' => 'array',
        ];
    }

    /** Planned quantity for one request line, 0 when the line is not in this shipment. */
    public function plannedQtyFor(string $requestItemId): float
    {
        foreach ($this->planned_qty ?? [] as $line) {
            if (($line['request_item_id'] ?? null) === $requestItemId) {
                return (float) $line['qty'];
            }
        }

        return 0.0;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DistributionPlan::class, 'plan_id');
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }

    public function tripJobs(): HasMany
    {
        return $this->hasMany(TripJob::class);
    }

    protected static function newFactory(): ShipmentFactory
    {
        return ShipmentFactory::new();
    }
}
