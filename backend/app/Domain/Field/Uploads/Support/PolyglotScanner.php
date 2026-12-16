<?php

namespace App\Domain\Field\Uploads\Support;

/**
 * Finds markup or script hidden in an image file (SR-47, SECURITY-PLAN T-49) without reading the compressed image data.
 *
 * Compressed pixel data (JPEG scan data, PNG `IDAT`, WebP `VP8 `/`VP8L`/`ALPH`/`ANMF`) is close to random, so a short
 * marker such as `<?=` occurs in it by chance (T-075 security review F1: about 10 % of 1.5 MB photos). It is skipped.
 * The places a payload can actually live are scanned instead:
 * - text metadata (JPEG COM and XMP, PNG `tEXt`/`iTXt`/`zTXt`, WebP `XMP `): every marker;
 * - other metadata (EXIF, ICC, unknown segments or chunks) and every byte after the end of the image: the long markers
 *   only, since EXIF thumbnails and phone trailers are compressed too.
 * A file whose structure cannot be walked is scanned whole for the long markers. The re-encode that follows remains
 * the control that guarantees the stored file holds pixels only; this scan refuses obvious polyglots early.
 */
final class PolyglotScanner
{
    /** @var list<string> */
    public const LONG_MARKERS = ['<?php', '<script', '<html', '<!doctype html', '<svg'];

    /** @var list<string> */
    public const ALL_MARKERS = [...self::LONG_MARKERS, '<?='];

    public static function containsMarkup(string $bytes, string $mime): bool
    {
        $parts = match ($mime) {
            'image/jpeg' => self::jpeg($bytes),
            'image/png' => self::png($bytes),
            'image/webp' => self::webp($bytes),
            default => null,
        } ?? ['text' => '', 'other' => $bytes];

        return self::has($parts['text'], self::ALL_MARKERS) || self::has($parts['other'], self::LONG_MARKERS);
    }

    /** @param  list<string>  $markers */
    private static function has(string $haystack, array $markers): bool
    {
        if ($haystack === '') {
            return false;
        }
        $lower = strtolower($haystack);
        foreach ($markers as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        return false;
    }

    /** @return array{text: string, other: string}|null */
    private static function jpeg(string $b): ?array
    {
        $len = strlen($b);
        if ($len < 4 || substr($b, 0, 2) !== "\xFF\xD8") {
            return null;
        }
        $text = $other = '';
        $i = 2;
        while ($i + 1 < $len) {
            if ($b[$i] !== "\xFF") {
                return null; // not at a marker: structure broken
            }
            $marker = ord($b[$i + 1]);
            if ($marker === 0xFF) {
                $i++; // fill byte

                continue;
            }
            if ($marker === 0xD9) {
                return ['text' => $text, 'other' => $other.substr($b, $i + 2)]; // EOI: the rest is trailer
            }
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD8)) {
                $i += 2; // markers without a length

                continue;
            }
            if ($i + 4 > $len) {
                return null;
            }
            $segment = unpack('n', substr($b, $i + 2, 2))[1];
            if ($segment < 2 || $i + 2 + $segment > $len) {
                return null;
            }
            $payload = substr($b, $i + 4, $segment - 2);
            if ($marker === 0xFE || ($marker === 0xE1 && str_starts_with($payload, 'http://ns.adobe.com/xap/'))) {
                $text .= $payload;
            } elseif ($marker >= 0xE0 && $marker <= 0xEF) {
                $other .= $payload;
            }
            $i += 2 + $segment;

            if ($marker === 0xDA) {
                // Scan data runs to the next marker that is not a stuffed 0xFF00 or a restart marker.
                while (($p = strpos($b, "\xFF", $i)) !== false && $p + 1 < $len) {
                    $next = ord($b[$p + 1]);
                    if ($next !== 0x00 && ($next < 0xD0 || $next > 0xD7)) {
                        break;
                    }
                    $i = $p + 2;
                }
                if ($p === false || $p + 1 >= $len) {
                    return null; // no EOI
                }
                $i = $p;
            }
        }

        return null;
    }

    /** @return array{text: string, other: string}|null */
    private static function png(string $b): ?array
    {
        $len = strlen($b);
        if ($len < 8 || substr($b, 0, 8) !== "\x89PNG\r\n\x1A\n") {
            return null;
        }
        $text = $other = '';
        $i = 8;
        while ($i + 12 <= $len) {
            $size = unpack('N', substr($b, $i, 4))[1];
            $type = substr($b, $i + 4, 4);
            if ($i + 12 + $size > $len) {
                return null;
            }
            $data = substr($b, $i + 8, $size);
            $i += 12 + $size;
            if ($type === 'IEND') {
                return ['text' => $text, 'other' => $other.substr($b, $i)];
            }
            if (in_array($type, ['tEXt', 'iTXt', 'zTXt'], true)) {
                $text .= $data;
            } elseif (! in_array($type, ['IDAT', 'fdAT', 'iCCP'], true)) {
                $other .= $data; // iCCP is deflate-compressed: skipped like the pixel data
            }
        }

        return null;
    }

    /** @return array{text: string, other: string}|null */
    private static function webp(string $b): ?array
    {
        $len = strlen($b);
        if ($len < 12 || substr($b, 0, 4) !== 'RIFF' || substr($b, 8, 4) !== 'WEBP') {
            return null;
        }
        $end = 8 + unpack('V', substr($b, 4, 4))[1];
        if ($end > $len) {
            return null;
        }
        $text = $other = '';
        $i = 12;
        while ($i + 8 <= $end) {
            $type = substr($b, $i, 4);
            $size = unpack('V', substr($b, $i + 4, 4))[1];
            if ($i + 8 + $size > $end) {
                return null;
            }
            $data = substr($b, $i + 8, $size);
            $i += 8 + $size + ($size % 2);
            if ($type === 'XMP ') {
                $text .= $data;
            } elseif (! in_array($type, ['VP8 ', 'VP8L', 'ALPH', 'ANMF'], true)) {
                $other .= $data;
            }
        }

        return ['text' => $text, 'other' => $other.substr($b, $end)];
    }
}
