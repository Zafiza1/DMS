<?php

namespace App\Domain\Identity\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\RoleChangeRequestFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Four-eyes change request (DATABASE-SCHEMA 10.2, API 5.9). The row CHECKs (no self change, confirmer is neither
 * requester nor target, confirmation required before `applied`) are database-enforced. `payload` never holds a
 * password, hash, token or secret and is never updated after insert; the pending e-mail and password hash of a
 * credential change live in `pending_credentials` (APR-0012). Security-relevant columns
 * (requested_by, requires_confirmation, status, decided_by, decided_at) are NOT mass-assignable: the
 * service sets them explicitly (attribute assignment or forceFill), never from request input.
 */
class RoleChangeRequest extends Model
{
    /** @use HasFactory<RoleChangeRequestFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const TYPE_ROLES = 'roles';

    public const TYPE_CREDENTIALS = 'credentials';

    public const TYPE_DEACTIVATE = 'deactivate';

    /** Logical type only: stored as `deactivate` with payload `{"action":"reactivate"}`. */
    public const TYPE_REACTIVATE = 'reactivate';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'target_user_id', 'add_roles', 'remove_roles', 'change_type', 'payload', 'reason', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'add_roles' => 'array',
            'remove_roles' => 'array',
            'payload' => 'array',
            'requires_confirmation' => 'boolean',
            'decided_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return HasOne<PendingCredential, $this> */
    public function pendingCredential(): HasOne
    {
        return $this->hasOne(PendingCredential::class, 'role_change_request_id');
    }

    public function isReactivation(): bool
    {
        return $this->change_type === self::TYPE_DEACTIVATE && ($this->payload['action'] ?? null) === 'reactivate';
    }

    /** The type the API shows: `reactivate` is stored as `deactivate` plus a payload action. */
    public function logicalType(): string
    {
        return $this->isReactivation() ? self::TYPE_REACTIVATE : $this->change_type;
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    protected static function newFactory(): RoleChangeRequestFactory
    {
        return RoleChangeRequestFactory::new();
    }
}
