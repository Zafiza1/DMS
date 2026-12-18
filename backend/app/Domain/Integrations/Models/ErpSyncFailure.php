<?php

namespace App\Domain\Integrations\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consecutive-failure counter and quarantine per ERP document (DATABASE-SCHEMA 7.5, ADR-0005 D3). Quarantine after 5
 * consecutive failed runs; a new revision or an audited retry clears the row. Counters and attribution are set by the
 * sync service (forceFill), so nothing is mass-assignable (T-043 review F4: every column here needs forceFill/forceCreate). No created_at/updated_at (first/last failed are the times).
 */
class ErpSyncFailure extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    public const QUARANTINE_AFTER = 5;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'consecutive_failures' => 'integer',
            'last_revision' => 'integer',
            'first_failed_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'quarantined_at' => 'datetime',
            'retried_at' => 'datetime',
        ];
    }

    public function erpConnection(): BelongsTo
    {
        return $this->belongsTo(ErpConnection::class, 'system', 'system');
    }

    public function lastRun(): BelongsTo
    {
        return $this->belongsTo(ErpSyncRun::class, 'last_run_id');
    }

    public function retrier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retried_by');
    }
}
