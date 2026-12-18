<?php

namespace App\Domain\Locations\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use Database\Factories\DataMigrationLogFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Old/new values of rows changed by data migrations 013, 015 and 022, for idempotent re-runs and rollback
 * (DATABASE-SCHEMA section 13). Holds copies of request fields: classified like the request. Never store
 * plaintext PII values of encrypted columns here (022 logs ids only).
 */
class DataMigrationLog extends Model
{
    /** @use HasFactory<DataMigrationLogFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    protected $table = 'data_migration_log';

    public $timestamps = false;

    protected $fillable = [
        'migration', 'entity_type', 'entity_id', 'field', 'old_value', 'new_value', 'migrated_at', 'rolled_back_at',
    ];

    protected function casts(): array
    {
        return [
            'old_value' => 'array',
            'new_value' => 'array',
            'migrated_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DataMigrationLogFactory
    {
        return DataMigrationLogFactory::new();
    }
}
