<?php

namespace App\Domain\Fleet\Crew\Exceptions;

use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;

/** Business refusals of the crew API with stable catalogue codes (API-SPEC 4a, 5.4). */
class CrewProblem extends ApiProblem
{
    /** 409: the leave period overlaps another leave of the same crew member. */
    public static function leaveOverlap(): self
    {
        return self::of('CREW_LEAVE_OVERLAP', details: [
            ['field' => 'from', 'issue' => 'CREW_LEAVE_OVERLAP', 'message' => Language::pick('Periode cuti bertumpuk dengan cuti lain.', 'This leave overlaps another leave.')],
        ]);
    }

    /** 429: more than 30 PII reveals in one hour by one user (PC-03, SR-71). */
    public static function revealLimit(int $retryAfterSeconds): self
    {
        return self::of('RATE_LIMITED', ['n' => $retryAfterSeconds], [['issue' => 'RATE_LIMITED', 'retryAfterSeconds' => $retryAfterSeconds]], headers: ['Retry-After' => (string) $retryAfterSeconds]);
    }
}
