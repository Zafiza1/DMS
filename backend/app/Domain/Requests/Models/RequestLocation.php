<?php

namespace App\Domain\Requests\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestLocation extends Model
{
    use HasUuids;

    protected $fillable = [
        'distribution_request_id', 'seq', 'role', 'location_name',
        'address', 'contact_name', 'contact_phone', 'time_window_start',
        'time_window_end', 'lat', 'lng', 'location_id',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }
}
