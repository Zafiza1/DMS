<?php

namespace App\Domain\Integrations\Erp\Mapping;

use App\Domain\Integrations\Erp\Dto\ErpPartner;
use App\Domain\Locations\Models\Location;
use Illuminate\Support\Collection;

/**
 * How a partner's places are told apart in `locations.erp_partner_code` (unique, 60 characters): the partner code, then
 * ` #` and a short hash of the address as the ERP writes it. The address in DMS can be corrected without losing the link,
 * and another address in the ERP is another place. A code without a hash is a place with no ERP address, or typed by hand.
 */
class ErpPartnerLocations
{
    private const MAX = 60;

    private const HASH = 8;

    public static function key(string $partnerCode, ?string $address = null): string
    {
        return self::hasAddress($address)
            ? self::prefix($partnerCode).substr(sha1(self::normalise((string) $address)), 0, self::HASH)
            : rtrim(mb_substr($partnerCode, 0, self::MAX));
    }

    /** The place a document is for: the one with its address, or without an address the only one known. Null: a person picks. */
    public static function resolve(ErpPartner $partner): ?Location
    {
        $places = self::of($partner->code);
        if (! self::hasAddress($partner->address)) {
            return $places->count() === 1 ? $places->first() : null;
        }

        return $places->firstWhere('erp_partner_code', self::key($partner->code, $partner->address))
            ?? $places->first(fn (Location $location) => self::normalise((string) $location->address) === self::normalise((string) $partner->address));
    }

    /** @return Collection<int, Location> every place of the partner */
    public static function of(string $partnerCode): Collection
    {
        $prefix = self::prefix($partnerCode);

        // LIKE only narrows the search (a name may hold `%` or `_`); the comparison below decides.
        return Location::query()->where('erp_partner_code', self::key($partnerCode))->orWhere('erp_partner_code', 'like', $prefix.'%')->orderBy('code')->get()
            ->filter(fn (Location $location) => $location->erp_partner_code === self::key($partnerCode)
                || (str_starts_with($location->erp_partner_code, $prefix) && preg_match('/\A[0-9a-f]{8}\z/', substr($location->erp_partner_code, strlen($prefix))) === 1))
            ->values();
    }

    /** `-` and the like are what people type into a required field; they name no place. */
    public static function hasAddress(?string $address): bool
    {
        return $address !== null && preg_match('/\pL/u', $address) === 1;
    }

    public static function normalise(string $text): string
    {
        return mb_strtolower(trim((string) preg_replace('/[\s,.]+/u', ' ', $text)));
    }

    private static function prefix(string $partnerCode): string
    {
        return rtrim(mb_substr($partnerCode, 0, self::MAX - self::HASH - 2)).' #';
    }
}
