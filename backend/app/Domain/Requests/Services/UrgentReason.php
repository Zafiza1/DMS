<?php

namespace App\Domain\Requests\Services;

use App\Domain\Requests\Exceptions\RequestProblem;

/** The urgent-priority rule (API-SPEC 4a A, FR-003): a trimmed reason of 10 to 500 characters is stored with `urgent`. */
final class UrgentReason
{
    public const MIN = 10;

    public const MAX = 500;

    /** @return string|null the trimmed reason for an urgent request, null for any other priority */
    public static function resolve(string $priority, ?string $reason): ?string
    {
        if ($priority !== 'urgent') {
            return null;
        }
        $reason = trim((string) $reason);
        $length = mb_strlen($reason);
        if ($length < self::MIN) {
            throw RequestProblem::urgentReasonRequired();
        }
        if ($length > self::MAX) {
            throw RequestProblem::urgentReasonTooLong();
        }

        return $reason;
    }
}
