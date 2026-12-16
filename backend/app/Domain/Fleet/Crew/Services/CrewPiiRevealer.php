<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Crew\Events\CrewPiiRevealThresholdReached;
use App\Domain\Fleet\Crew\Exceptions\CrewProblem;
use App\Domain\Fleet\Models\CrewMember;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Audited unmask of one PII field of one crew member (PC-03, SECURITY-PLAN 6.2, threat T-81).
 * Limit: 30 reveals per hour per user (429 RATE_LIMITED); the 21st reveal raises an alert event for T-084.
 * The audit row names user, crew and field, never the value; the value is returned to the caller only
 * after the audit row is written.
 */
class CrewPiiRevealer
{
    public const LIMIT = 30;

    public const ALERT_AFTER = 20;

    public const WINDOW_SECONDS = 3600;

    public function reveal(User $actor, CrewMember $crew, string $field): ?string
    {
        $key = 'crew-pii-reveal:'.$actor->getKey();
        $count = RateLimiter::hit($key, self::WINDOW_SECONDS); // atomic increment: concurrent calls cannot slip past the limit

        if ($count > self::LIMIT) {
            if ($count === self::LIMIT + 1) { // one audit row per user per window: a flood of refusals cannot flood audit_logs
                AuditLogger::record('crew.pii_reveal_refused', $crew, null, ['field' => $field, 'reason' => 'rate_limited']);
            }

            throw CrewProblem::revealLimit(RateLimiter::availableIn($key));
        }

        $value = $crew->getAttribute($field);
        AuditLogger::record('crew.pii_revealed', $crew, null, ['field' => $field]);

        if ($count === self::ALERT_AFTER + 1) {
            AuditLogger::record('crew.pii_reveal_alert', $crew, null, ['count' => $count, 'window_seconds' => self::WINDOW_SECONDS]);
            event(new CrewPiiRevealThresholdReached((string) $actor->getKey(), $count, self::WINDOW_SECONDS));
        }

        return is_string($value) ? $value : null;
    }
}
