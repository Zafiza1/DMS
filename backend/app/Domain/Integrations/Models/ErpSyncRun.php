<?php

namespace App\Domain\Integrations\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One ERP sync run (DATABASE-SCHEMA 7.3). At most one `queued`/`running` run per system (partial unique
 * `uq_erp_run_active`; a violation maps to 409 SYNC_IN_PROGRESS). `error_message` is closed-catalogue text only,
 * never exception or ERP-supplied text (ADR-0005 D8). Timestamps are the run's own columns (no created_at/updated_at).
 *
 * Nothing is mass-assignable: runs are written only by the sync service (forceCreate/forceFill), never from input.
 */
class ErpSyncRun extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    public const STATUS_QUEUED = 'queued';

    public const STATUS_RUNNING = 'running';

    public const STATUSES = ['queued', 'running', 'succeeded', 'partial', 'failed'];

    public const ACTIVE_STATUSES = [self::STATUS_QUEUED, self::STATUS_RUNNING];

    public const TRIGGERS = ['schedule', 'manual'];

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'heartbeat_at' => 'datetime',
            'cursor_before' => 'datetime',
            'cursor_after' => 'datetime',
            'docs_read' => 'integer',
            'docs_created' => 'integer',
            'docs_updated' => 'integer',
            'docs_skipped' => 'integer',
            'docs_failed' => 'integer',
            'docs_warned' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function erpConnection(): BelongsTo
    {
        return $this->belongsTo(ErpConnection::class, 'system', 'system');
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ErpSyncRunItem::class, 'run_id');
    }
}
