<?php

namespace App\Domain\Fleet\Crew\Events;

/**
 * A user passed 20 crew PII reveals within one hour (PC-03, threat T-81). T-084 turns it into a notification.
 * Carries ids and counts only, never a value.
 */
final class CrewPiiRevealThresholdReached
{
    public function __construct(
        public readonly string $userId,
        public readonly int $count,
        public readonly int $windowSeconds,
    ) {}
}
