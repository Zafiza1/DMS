<?php

namespace App\Domain\Integrations\Erp\Sync;

use Illuminate\Database\Eloquent\Model;

/** A master data code (`A-Z 0-9 . _ -`, 30 characters) made from an ERP text, numbered when it is taken. */
class FreeCode
{
    /** @param  class-string<Model>  $model */
    public static function for(string $model, string $text, string $fallback): string
    {
        $base = trim(substr((string) preg_replace('/[^A-Z0-9._-]+/', '-', strtoupper($text)), 0, 26), '-._') ?: $fallback;
        for ($code = $base, $n = 2; $model::query()->where('code', $code)->exists(); $n++) {
            $code = "{$base}-{$n}";
        }

        return $code;
    }
}
