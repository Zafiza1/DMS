<?php

namespace App\Domain\Field\Models;

use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldEventDiscardFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Discard notice for an event that never reached the server (DATABASE-SCHEMA 8.3). Append-only (T-046), no
 * timestamps of its own: `received_at` is the server time. No FK to field_events by design.
 */
class FieldEventDiscard extends Model
{
    /** @use HasFactory<FieldEventDiscardFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public $timestamps = false;

    public const REASONS = ['SALAH_INPUT', 'TIDAK_JADI', 'SUDAH_DITANGANI_SUPERVISOR', 'LAINNYA', 'WIPED_WITH_UNSENT'];

    protected $fillable = ['client_event_id', 'trip_id', 'event_type', 'client_at', 'reason_code', 'reason_text', 'summary'];

    protected function casts(): array
    {
        return [
            'client_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function assistSession(): BelongsTo
    {
        return $this->belongsTo(FieldAssistSession::class, 'assist_session_id');
    }

    protected static function newFactory(): FieldEventDiscardFactory
    {
        return FieldEventDiscardFactory::new();
    }
}
