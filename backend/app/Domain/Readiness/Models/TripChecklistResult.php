<?php

namespace App\Domain\Readiness\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item answer of a submitted checklist (DATABASE-SCHEMA 9.2). `label` and `critical` are copied from the template
 * at submit time (so later template edits do not rewrite history): the client cannot supply them, hence guarded.
 */
class TripChecklistResult extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['item_key', 'ok', 'note'];

    protected function casts(): array
    {
        return [
            'critical' => 'boolean',
            'ok' => 'boolean',
        ];
    }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(TripChecklist::class, 'trip_checklist_id');
    }
}
