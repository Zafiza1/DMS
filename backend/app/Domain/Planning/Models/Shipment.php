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
        return $this->qtyIn($this->planned_qty, $requestItemId);
    }

    /** Delivered quantity for one request line, as the driver reported or the office confirmed it. */
    public function actualQtyFor(string $requestItemId): float
    {
        return $this->qtyIn($this->actual_qty, $requestItemId);
    }

    /** @param  list<array{request_item_id?: string, qty?: float}>|null  $lines */
    private function qtyIn(?array $lines, string $requestItemId): float
    {
        foreach ($lines ?? [] as $line) {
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
