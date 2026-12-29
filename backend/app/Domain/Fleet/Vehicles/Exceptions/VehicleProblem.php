<?php

namespace App\Domain\Fleet\Vehicles\Exceptions;

use App\Support\Errors\ApiProblem;
use App\Support\Language\Language;

/** Business refusals of the vehicle API with stable catalogue codes (API-SPEC 4a, 5.4). */
class VehicleProblem extends ApiProblem
{
    /** 409: the vehicle has no active downtime block to clear. */
    public static function notInDowntime(): self
    {
        return self::of('NOT_IN_DOWNTIME');
    }

    /** 409: a downtime block is active; it is cleared with a note, not by setting the status. */
    public static function downtimeActive(): self
    {
        return self::of('DOWNTIME_ACTIVE');
    }

    /** 422 NOTE_REQUIRED: clearing downtime needs a note of at least 10 characters. */
    public static function noteRequired(): self
    {
        return self::of('NOTE_REQUIRED', details: [
            ['field' => 'note', 'issue' => 'NOTE_REQUIRED', 'message' => Language::pick('Catatan wajib diisi (minimal 10 karakter).', 'A note is required (at least 10 characters).')],
        ]);
    }
}
