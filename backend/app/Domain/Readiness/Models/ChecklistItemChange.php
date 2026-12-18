<?php

namespace App\Domain\Readiness\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pending change to the checklist template (DATABASE-SCHEMA 9.1): any change touching `critical` waits here until a
 * Manager other than the requester confirms (CHECK `decided_by <> requested_by`, SOD-18). One pending change per
 * item (`uq_cic_pending`). Status, requester and decision columns are guarded: the service writes them with forceFill().
 */
class ChecklistItemChange extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public $timestamps = false;

    public const KINDS = ['create', 'update', 'deactivate'];

    public const STATUSES = ['pending', 'confirmed', 'rejected', 'cancelled'];

    protected $fillable = ['item_id', 'kind', 'proposed'];

    protected function casts(): array
    {
        return [
            'proposed' => 'array',
            'requested_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ChecklistItem::class, 'item_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
