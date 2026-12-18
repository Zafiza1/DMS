<?php

namespace App\Domain\Requests\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Warning raised on a request, mostly by the ERP pull (DATABASE-SCHEMA 3.2). Columns only; behaviour is T-056. */
class RequestWarning extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    protected $fillable = [
        'distribution_request_id', 'code', 'severity', 'data', 'status', 'raised_by_run_id',
        'raised_at', 'acknowledged_by', 'acknowledged_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'raised_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
