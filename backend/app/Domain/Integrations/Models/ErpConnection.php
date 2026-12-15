<?php

namespace App\Domain\Integrations\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ERP connection settings (DATABASE-SCHEMA 7.1, ADR-0005, SR-30/31). The `secret` column holds ciphertext of the
 * `encrypted` cast (APP_KEY) and is NEVER serialised: it is hidden, so toArray()/toJson() (API, audit before/after,
 * logs) cannot carry it. The API is write-only for the secret and reports `hasSecret()` instead.
 *
 * `secret`, `secret_changed_at` and `updated_by` are not mass-assignable (the app runs with
 * Model::preventSilentlyDiscardingAttributes: create()/fill() with them throws). The settings service sets them with
 * forceFill(), discards the secret when the base_url host changes, and audits "secret changed" only.
 */
class ErpConnection extends Model
{
    use HasUuids;

    public const AUTH_TYPES = ['api_key', 'bearer'];

    public const MIN_INTERVAL_MINUTES = 5;

    protected $fillable = ['system', 'base_url', 'auth_type', 'is_active', 'interval_minutes'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'secret_changed_at' => 'datetime',
            'is_active' => 'boolean',
            'interval_minutes' => 'integer',
        ];
    }

    /**
     * T-043 review F3, ADR-0005 D9: credentials are never sent to a newly chosen host. Whenever a save changes the
     * host (or port) of `base_url` and does not set a new secret in the same save, the stored secret is discarded, so
     * no code path (service, tinker, seeder) can keep the old credential on a new endpoint. Query-builder writes
     * bypass model events; the settings service (T-071) goes through the model.
     */
    protected static function booted(): void
    {
        static::saving(function (ErpConnection $connection) {
            if (! $connection->exists || ! $connection->isDirty('base_url') || $connection->isDirty('secret')) {
                return;
            }
            if (self::authority($connection->getOriginal('base_url')) !== self::authority($connection->base_url)) {
                $connection->secret = null;
                $connection->secret_changed_at = null;
            }
        });
    }

    /** Lower-case `host:port` of a URL; a string that does not parse compares as itself, so a change is still seen. */
    private static function authority(?string $url): string
    {
        $parts = parse_url((string) $url);
        if (! is_array($parts) || ! isset($parts['host'])) {
            return mb_strtolower(trim((string) $url));
        }
        $port = $parts['port'] ?? (($parts['scheme'] ?? 'https') === 'http' ? 80 : 443);

        return mb_strtolower($parts['host']).':'.$port;
    }

    public function hasSecret(): bool
    {
        return ($this->attributes['secret'] ?? null) !== null;
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(ErpSyncRun::class, 'system', 'system');
    }
}
