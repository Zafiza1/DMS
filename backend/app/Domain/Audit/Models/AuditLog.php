<?php

namespace App\Domain\Audit\Models;

use App\Models\Concerns\StoresDateTimesInUtc;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasUuids;
    use StoresDateTimesInUtc;

    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_user_id', 'action', 'entity_type', 'entity_id',
        'before', 'after', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
