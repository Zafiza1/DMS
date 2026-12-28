<?php

namespace App\Domain\Integrations\Erp\Dto;

/** One unit an item is also counted in: 1 `unit` is `ratio` times `baseUnit`. */
final readonly class ErpItemUnit
{
    public function __construct(public string $unit, public float $ratio, public string $baseUnit) {}

    /**
     * How many `$to` make one `$from`; null when the units do not say so.
     *
     * @param  list<self>  $units
     */
    public static function factor(array $units, string $from, string $to): ?float
    {
        $key = fn (string $unit): string => mb_strtolower(trim($unit));
        foreach (array_unique(array_map(fn (self $u) => $key($u->baseUnit), $units)) as $base) {
            $inBase = [$base => 1.0];
            foreach ($units as $unit) {
                if ($key($unit->baseUnit) === $base && $key($unit->unit) !== $base) {
                    $inBase[$key($unit->unit)] = $unit->ratio;
                }
            }
            if (isset($inBase[$key($from)], $inBase[$key($to)])) {
                return $inBase[$key($from)] / $inBase[$key($to)];
            }
        }

        return null;
    }
}
