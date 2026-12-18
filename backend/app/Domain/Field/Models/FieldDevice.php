<?php

namespace App\Domain\Field\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Database\Factories\FieldDeviceFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Device and session control (DATABASE-SCHEMA 8.4). A revoked row keeps the device id denied for new tokens until
 * a Supervisor re-enables it. Ownership and revocation columns are NOT mass-assignable. `device_name` can identify
 * a person (PII-lite): keep it out of logs.
 */
class FieldDevice extends Model
{
    /** @use HasFactory<FieldDeviceFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public $timestamps = false;

    protected $fillable = ['device_id', 'device_name'];

    protected $hidden = ['token_id', 'device_name'];

    protected function casts(): array
    {
        return [
            'token_id' => 'integer',
            'last_seen_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    protected static function newFactory(): FieldDeviceFactory
    {
        return FieldDeviceFactory::new();
    }
}
