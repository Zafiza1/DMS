<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * The calendar day of the operation (WIB). The application clock is UTC, so between 00:00 and 07:00 WIB `now()` is
 * still on the day before: every "today" and every date of a moment must come from here.
 */
final class BusinessDay
{
    public const ZONE = 'Asia/Jakarta';

    /** Today's date as a plain date (midnight UTC, the way date columns are cast), to compare with date columns. */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::parse(CarbonImmutable::now(self::ZONE)->toDateString());
    }

    /** The WIB date (YYYY-MM-DD) on which a moment falls. */
    public static function dateOf(DateTimeInterface|string $at): string
    {
        return CarbonImmutable::parse($at)->setTimezone(self::ZONE)->toDateString();
    }

    /** The moment a WIB date begins, in UTC. */
    public static function start(DateTimeInterface|string $day): CarbonImmutable
    {
        return CarbonImmutable::parse(self::plain($day), self::ZONE)->utc();
    }

    /** The last moment of a WIB date, in UTC. */
    public static function end(DateTimeInterface|string $day): CarbonImmutable
    {
        return CarbonImmutable::parse(self::plain($day), self::ZONE)->endOfDay()->utc();
    }

    /** A filter bound: a date alone means the whole WIB day, a full timestamp is taken as given. */
    public static function bound(string $value, bool $upper): CarbonImmutable
    {
        if (strlen($value) > 10) {
            return CarbonImmutable::parse($value)->utc();
        }

        return $upper ? self::end($value) : self::start($value);
    }

    private static function plain(DateTimeInterface|string $day): string
    {
        return $day instanceof DateTimeInterface ? $day->format('Y-m-d') : substr($day, 0, 10);
    }
}
