<?php

namespace App\Domain\Requests\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'distribution_request_id', 'line_no', 'direction', 'description', 'item_code',
        'qty', 'uom', 'weight_kg', 'volume_m3', 'asset_tracking_mode', 'cargo_class',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'weight_kg' => 'decimal:2',
            'volume_m3' => 'decimal:3',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }
}
