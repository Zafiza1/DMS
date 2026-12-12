<?php

namespace App\Domain\Locations\Services;

/**
 * Normalised identity of a place: trim, collapse whitespace, lowercase; the dedupe key is sha256("name|address").
 * Byte-for-byte the same function as migration 013 (`keyFor`), so locations made by 013, by the
 * migrate-from-requests tool and by the duplicate check agree on what "the same place" means. A test keeps
 * the two equal.
 */
final class LocationKey
{
    public static function normalise(?string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $value)));
    }

    public static function for(?string $name, ?string $address): string
    {
        return hash('sha256', self::normalise($name).'|'.self::normalise($address));
    }

    /** Stored form of a name: trimmed, whitespace collapsed (case kept). */
    public static function tidy(?string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }
}
