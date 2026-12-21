<?php

namespace App\Domain\Security\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** One alert of the engine (T-084, SECURITY-PLAN §8.3). Insert-only for the application role. */
class SecurityAlert extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'rule', 'severity', 'dedupe_key', 'window_start', 'subject_type', 'subject_id',
        'summary', 'details', 'recipients', 'notified', 'notified_count',
    ];

    protected function casts(): array
    {
        return [
            'window_start' => 'datetime',
            'details' => 'array',
            'recipients' => 'array',
            'notified' => 'boolean',
            'notified_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
