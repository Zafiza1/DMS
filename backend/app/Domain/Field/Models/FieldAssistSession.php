<?php

namespace App\Domain\Field\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldAssistSessionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Supervisor assist session, max 15 minutes (DATABASE-SCHEMA 8.3b, S7-07). Identity, parties, device and times
 * are immutable (T-046 trigger); only the four close/confirm columns move, each NULL to a value. Nothing is
 * mass-assignable: the assist service sets every column with forceFill()/forceCreate(). `issued_at` must come from
 * the server clock, never a request (the CHECKs only bound the window relative to it).
 */
class FieldAssistSession extends Model
{
    /** @use HasFactory<FieldAssistSessionFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public const UPDATED_AT = null;

    public const MAX_MINUTES = 15;

    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'ended_at' => 'datetime',
            'driver_confirmed_at' => 'datetime',
            'driver_disputed_at' => 'datetime',
        ];
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_user_id');
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(FieldEvent::class, 'assist_session_id');
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(FieldUpload::class, 'assist_session_id');
    }

    protected static function newFactory(): FieldAssistSessionFactory
    {
        return FieldAssistSessionFactory::new();
    }
}
