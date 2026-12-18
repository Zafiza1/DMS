<?php

namespace App\Models\Concerns;

/**
 * Datetime columns hold UTC wall-clock values (app timezone UTC). Eloquent formats a Carbon value in its OWN
 * timezone when storing, so an API value with an offset ("2027-03-01T08:00:00+07:00") used to be stored as 08:00 UTC,
 * 7 hours off. Converting to the app timezone first stores the same instant; UTC and offset-less values are unchanged.
 */
trait StoresDateTimesInUtc
{
    public function fromDateTime($value)
    {
        return empty($value) ? $value : $this->asDateTime($value)->setTimezone(config('app.timezone'))->format($this->getDateFormat());
    }
}
