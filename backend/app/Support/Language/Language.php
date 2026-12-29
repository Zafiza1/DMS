<?php

namespace App\Support\Language;

/**
 * Language of the texts the server writes for a person. The web app names its language in the `X-DMS-Language` header;
 * anything else (field app, console, queue, other clients) gets Indonesian. The header is read per call and nothing is
 * kept between requests.
 */
final class Language
{
    public const HEADER = 'X-DMS-Language';

    /** 'id' or 'en'. */
    public static function current(): string
    {
        return request()->header(self::HEADER) === 'en' ? 'en' : 'id';
    }

    /** The wording for the language of this request. */
    public static function pick(string $indonesian, string $english): string
    {
        return self::current() === 'en' ? $english : $indonesian;
    }

    /** A stored code (status, cargo class, dimension, ...) as a word; an unknown code shows as it is. */
    public static function term(string $code): string
    {
        $key = 'terms.'.$code;
        $text = trans($key, [], self::current());

        return is_string($text) && $text !== $key ? $text : $code;
    }

    /** @param  array<int, string>  $codes */
    public static function terms(array $codes): string
    {
        return implode(', ', array_map(self::term(...), $codes));
    }
}
