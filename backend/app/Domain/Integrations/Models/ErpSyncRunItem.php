<?php

namespace App\Domain\Integrations\Models;

use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One document outcome of a run (DATABASE-SCHEMA 7.4). Append-only (T-046 trigger, immutability rule S7-01): no
 * updated_at, never changed after insert; the payload is not stored, `field_names` holds field names only, never values.
 * Written only by the sync service (forceCreate), so nothing is mass-assignable.
 */
class ErpSyncRunItem extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    public const OUTCOMES = ['created', 'updated', 'skipped', 'failed', 'warning'];

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'field_names' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(ErpSyncRun::class, 'run_id');
    }

    public function distributionRequest(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'distribution_request_id');
    }
}
