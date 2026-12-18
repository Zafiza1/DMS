<?php

namespace App\Domain\Integrations\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cursor and fencing in one row per system (DATABASE-SCHEMA 7.2, ADR-0005 D3). Every cursor write is
 * `UPDATE ... WHERE system = ? AND owner_run_id = ?` (zero rows = ownership lost) and never moves the cursor
 * backwards (`last_changed_at IS NULL OR last_changed_at <= :new` in the same statement). So nothing is
 * mass-assignable and the sync service uses query-builder compare-and-set updates, not save().
 */
class ErpSyncCursor extends Model
{
    use StoresDateTimesInUtc;

    public const CREATED_AT = null;

    protected $primaryKey = 'system';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'last_changed_at' => 'datetime',
            'heartbeat_at' => 'datetime',
        ];
    }

    public function ownerRun(): BelongsTo
    {
        return $this->belongsTo(ErpSyncRun::class, 'owner_run_id');
    }

    public function erpConnection(): BelongsTo
    {
        return $this->belongsTo(ErpConnection::class, 'system', 'system');
    }
}
