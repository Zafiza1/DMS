<?php

namespace App\Domain\Fleet\Crew\Support;

/** Masked display of crew identifiers (SECURITY-PLAN 6.2): fixed-width stars and the last 4 characters. */
final class PiiMask
{
    /** Revealable fields of a crew member (also the encrypted columns, T-047/T-048). */
    public const FIELDS = ['id_number', 'license_no'];

    public static function mask(?string $value, string $field): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $prefix = $field === 'id_number' ? '**** **** **** ' : '**** ';

        // A value of 4 characters or less would be shown whole by "last 4": show nothing instead.
        return mb_strlen($value) <= 4 ? rtrim($prefix) : $prefix.mb_substr($value, -4);
    }
}
