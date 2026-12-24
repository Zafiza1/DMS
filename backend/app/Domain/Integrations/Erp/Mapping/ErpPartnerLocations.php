<?php

namespace App\Domain\Integrations\Erp\Mapping;

use App\Domain\Integrations\Erp\Dto\ErpPartner;
use App\Domain\Locations\Models\Location;
use Illuminate\Support\Collection;

/**
 * How a partner's places are told apart in `locations.erp_partner_code` (unique, 60 characters): the partner's own
 * address carries the partner code itself, a delivery address the code plus ` #<address id>`.
 */
class ErpPartnerLocations
{
    private const MAX = 60;

    private const SUFFIX_ROOM = 15;

    public static function key(string $partnerCode, ?int $addressId = null): string
    {
        return $addressId === null
            ? rtrim(mb_substr($partnerCode, 0, self::MAX))
            : self::prefix($partnerCode).$addressId;
    }

    /** The place a document is for: the only one known, else the one with the document's address, else null (a person picks). */
    public static function resolve(ErpPartner $partner): ?Location
    {
        $places = self::of($partner->code);
        if ($places->count() <= 1) {
            return $places->first();
        }
        $address = self::normalise((string) $partner->address);

        return $address === '' ? null : $places->first(fn (Location $location) => self::normalise((string) $location->address) === $address);
    }

    /** @return Collection<int, Location> */
    private static function of(string $partnerCode): Collection
    {
        $prefix = self::prefix($partnerCode);

        // LIKE only narrows the search (a name may hold `%` or `_`); the comparison below decides.
        return Location::query()->where('erp_partner_code', self::key($partnerCode))->orWhere('erp_partner_code', 'like', $prefix.'%')->orderBy('code')->get()
            ->filter(fn (Location $location) => $location->erp_partner_code === self::key($partnerCode)
                || (str_starts_with($location->erp_partner_code, $prefix) && ctype_digit(substr($location->erp_partner_code, strlen($prefix)))))
            ->values();
    }

    private static function prefix(string $partnerCode): string
    {
        return rtrim(mb_substr($partnerCode, 0, self::MAX - self::SUFFIX_ROOM)).' #';
    }

    public static function normalise(string $text): string
    {
        return mb_strtolower(trim((string) preg_replace('/[\s,.]+/u', ' ', $text)));
    }
}
