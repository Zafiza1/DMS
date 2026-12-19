<?php

namespace App\Domain\Security\Alerts;

use Carbon\CarbonImmutable;

/**
 * One thing a rule found. `window` is the de-duplication window start (hour by default): the same rule, key and
 * window is stored and notified once. `notify` false records the alert without telling anyone again (the event was
 * already notified inline, or the ERP banner shows it).
 */
final readonly class Finding
{
    /**
     * @param  list<string>  $recipients  role codes
     * @param  array<string, mixed>  $details  ids and counts only, never PII
     */
    public function __construct(
        public string $rule,
        public string $dedupeKey,
        public string $summary,
        public array $recipients,
        public CarbonImmutable $window,
        public string $severity = 'warning',
        public array $details = [],
        public ?string $subjectType = null,
        public ?string $subjectId = null,
        public bool $notify = true,
    ) {}
}
