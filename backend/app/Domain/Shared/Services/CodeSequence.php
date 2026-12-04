<?php

namespace App\Domain\Shared\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Human-readable, gap-tolerant sequential codes per prefix (DR-000123, DP-000045, SHP-000201, TRIP-00088),
 * race-safe through a cache lock plus a row lock on `code_sequences`.
 */
class CodeSequence
{
    /** Zero-padded width per prefix; codes stay within the 20-character columns. */
    private const WIDTHS = ['TRIP' => 5];

    public function next(string $prefix): string
    {
        return Cache::lock('code-sequence:'.$prefix, 10)->block(5, function () use ($prefix) {
            return DB::transaction(function () use ($prefix) {
                $row = DB::table('code_sequences')->where('prefix', $prefix)->lockForUpdate()->first();

                if ($row === null) {
                    DB::table('code_sequences')->insert(['prefix' => $prefix, 'last_value' => 1]);
                    $next = 1;
                } else {
                    $next = $row->last_value + 1;
                    DB::table('code_sequences')->where('prefix', $prefix)->update(['last_value' => $next]);
                }

                return sprintf('%s-%0'.(self::WIDTHS[$prefix] ?? 6).'d', $prefix, $next);
            });
        });
    }
}
