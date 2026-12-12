<?php

namespace App\Domain\Readiness\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pre-trip checklist template item (DATABASE-SCHEMA 9.1). `critical` is NOT mass-assignable: any change that touches
 * it needs Manager confirmation (SOD-18) through ChecklistItemChange, and a new item takes its flag from the
 * `app_settings.checklist_critical_default` (decided false, 2026-12-12) via forceFill(). `updated_by` is set by the
 * service. Label, order and active flag are the "apply at once" edits.
 */
class ChecklistItem extends Model
{
    use HasUuids;

    protected $fillable = ['item_key', 'label', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'critical' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function changes(): HasMany
    {
        return $this->hasMany(ChecklistItemChange::class, 'item_id');
    }
}
