<?php

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /** `$actorUserId` names the actor when nobody is authenticated yet, as at login (SEC-10). */
    public static function record(string $action, ?Model $entity = null, ?array $before = null, ?array $after = null, int|string|null $actorUserId = null): AuditLog
    {
        $request = request();

        return AuditLog::create([
            'actor_user_id' => $actorUserId ?? Auth::id(),
            'action' => $action,
            'entity_type' => $entity ? $entity->getMorphClass() : null,
            'entity_id' => $entity?->getKey(),
            'before' => $before,
            'after' => $after,
            'ip' => $request?->ip(),
            'user_agent' => Str::limit((string) $request?->userAgent(), 500, ''),
        ]);
    }
}
