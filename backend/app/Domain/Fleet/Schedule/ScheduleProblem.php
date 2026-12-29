<?php

namespace App\Domain\Fleet\Schedule;

use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;

/** Business refusals of the schedule board API with stable catalogue codes (API-SPEC 4a, 5.2). */
class ScheduleProblem extends ApiProblem
{
    /** 422: the board shows at most `ScheduleBoard::MAX_DAYS` days (FR-024b). */
    public static function rangeTooLarge(int $max): self
    {
        return self::of('RANGE_TOO_LARGE', ['max' => $max], details: [
            ['field' => 'to', 'issue' => 'RANGE_TOO_LARGE', 'message' => Language::pick("Maksimal {$max} hari", "At most {$max} days")],
        ]);
    }
}
