<?php

namespace App\Domain\Field\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldEventReviewFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The mutable side of a field event (DATABASE-SCHEMA 8.3a). Decisions are written once (T-046 trigger) and every
 * change writes audit_logs. Reviewer and decision columns are NOT mass-assignable: the review service sets them.
 */
class FieldEventReview extends Model
{
    /** @use HasFactory<FieldEventReviewFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const OUTCOMES = ['confirmed', 'dismissed', 'escalated'];

    protected $fillable = ['field_event_id'];

    protected function casts(): array
    {
        return [
            'needs_review' => 'boolean',
            'reviewed_at' => 'datetime',
            'driver_confirmed_at' => 'datetime',
            'driver_disputed_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(FieldEvent::class, 'field_event_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    protected static function newFactory(): FieldEventReviewFactory
    {
        return FieldEventReviewFactory::new();
    }
}
