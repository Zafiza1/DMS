<?php

namespace App\Domain\Identity\Cutover;

/** The signed Super Admin list of the cutover (CR-0001 3b step 1, ST-70) and its canonical SHA-256 (F2). */
final class SignedList
{
    /** @param  list<string>  $emails @return list<string> trimmed, lower-cased, unique, sorted; blanks dropped */
    public static function normalize(array $emails): array
    {
        $clean = array_values(array_unique(array_map(fn ($e) => mb_strtolower(trim((string) $e)), array_filter($emails, fn ($e) => trim((string) $e) !== ''))));
        sort($clean);

        return $clean;
    }

    /** @param  list<string>  $emails */
    public static function hash(array $emails): string
    {
        return hash('sha256', implode("\n", self::normalize($emails)));
    }
}
