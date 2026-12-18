<?php

namespace App\Domain\Field\Models;

use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldEventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One replayed field event (DATABASE-SCHEMA 8.1). Append-only: the T-046 trigger refuses UPDATE and DELETE, so
 * the model has no `updated_at`. Everything mutable about an event lives in FieldEventReview. The recorder
 * (`user_id`), outcome (`status`, `code`, `message`), server time, token/device and assist attribution are NOT
 * mass-assignable: the batch processor sets them from the authenticated context, never from request input.
 * `original_client_at` is copied by the server from the rejected original on a resend (never client-supplied).
 *
 * T-044 review F1: the app runs with Model::preventSilentlyDiscardingAttributes, so create()/fill() with a guarded
 * column throws. Services write the guarded columns with forceFill()/forceCreate() (a test covers that path).
 */
class FieldEvent extends Model
{
    /** @use HasFactory<FieldEventFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const UPDATED_AT = null;

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_BLOCKED = 'blocked';

    public const TYPES = ['checkin', 'checklist.submit', 'trip.start', 'stop.arrive', 'stop.complete', 'stop.depart', 'evidence.attach', 'trip.finish'];

    protected $fillable = [
        'client_event_id', 'trip_id', 'stop_id', 'on_behalf_of', 'type', 'plan_version', 'payload', 'client_at',
    ];

    /** token_id and device_id are internal correlation data: never serialised (Resources are the contract). */
    protected $hidden = ['token_id', 'device_id'];

    protected function casts(): array
    {
        return [
            'on_behalf' => 'boolean',
            'plan_version' => 'integer',
            'payload' => 'array',
            'clock_skew_ms' => 'integer',
            'late_after_token_expiry' => 'boolean',
            'token_id' => 'integer',
            'client_at' => 'datetime',
            'received_at' => 'datetime',
            'original_client_at' => 'datetime',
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

    public function stop(): BelongsTo
    {
        return $this->belongsTo(TripStop::class, 'stop_id');
    }

    public function onBehalfOf(): BelongsTo
    {
        return $this->belongsTo(CrewMember::class, 'on_behalf_of');
    }

    public function assistSession(): BelongsTo
    {
        return $this->belongsTo(FieldAssistSession::class, 'assist_session_id');
    }

    /** The rejected original this record retries ("Coba lagi"). */
    public function resendOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'resend_of_event_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(FieldEventReview::class);
    }

    protected static function newFactory(): FieldEventFactory
    {
        return FieldEventFactory::new();
    }
}
