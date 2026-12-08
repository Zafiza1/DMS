<?php

namespace App\Domain\Planning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Append-only full snapshot of a plan at a version, for audit and revert (FR-017). */
class PlanVersion extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['plan_id', 'version', 'snapshot', 'created_by'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Plan versions are append-only.'));
        static::deleting(fn () => throw new LogicException('Plan versions are append-only.'));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DistributionPlan::class, 'plan_id');
    }
}
