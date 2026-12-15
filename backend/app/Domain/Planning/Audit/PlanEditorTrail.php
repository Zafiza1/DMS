<?php

namespace App\Domain\Planning\Audit;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Planning\Models\DistributionPlan;

/**
 * Who has worked on a plan, from the audit trail (SR-76, SOD-03, R-5; ST-65).
 *
 * An editor is any actor of an audit row on the plan whose action starts with `plan.` (created, updated,
 * submitted, rejected, trip_assigned, ...). The match is by prefix on purpose: an action added later counts
 * without touching this class. Actions of other families (`loading_check.recorded`, `trip.dispatch_checked`,
 * `plan_change.*`) never match, so recording a loading check does not make anyone an editor.
 */
final class PlanEditorTrail
{
    /** @return list<string> distinct actor user ids */
    public static function editorIds(DistributionPlan $plan): array
    {
        return AuditLog::query()
            ->where('entity_type', $plan->getMorphClass())
            ->where('entity_id', $plan->id)
            ->where('action', 'like', 'plan.%')
            ->whereNotNull('actor_user_id')
            ->pluck('actor_user_id')
            ->unique()
            ->values()
            ->all();
    }

    public static function isEditor(DistributionPlan $plan, string $userId): bool
    {
        return in_array($userId, self::editorIds($plan), true);
    }
}
