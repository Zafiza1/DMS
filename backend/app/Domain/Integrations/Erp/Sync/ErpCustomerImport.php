<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Dto\ErpCustomer;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpCustomerSource;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPartnerLocations;
use App\Domain\Integrations\Erp\Mapping\ErpRequestMapper;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Copies ERP customers into the customer master and their addresses into the location master: the ones a person picks,
 * and during a sync the ones an order needs. The ERP is only read. What DMS already holds is never changed.
 *
 * @phpstan-type Place array{key: string, name: string, partner: string, customer: ?ErpCustomer, address: ?string, contactName: ?string, contactPhone: ?string, isActive: bool}
 */
class ErpCustomerImport
{
    private const UNKNOWN = 'Belum diisi';

    public function __construct(private readonly ErpAdapterResolver $adapters, private readonly ErpRequestMapper $mapper) {}

    /**
     * One row per place: the customer's own address and each delivery address.
     *
     * @return Collection<int, array{place: Place, status: string, location: ?Location}> status: linked, match (same name in DMS) or new
     *
     * @throws ErpAdapterException
     */
    public function preview(): Collection
    {
        $adapter = $this->adapters->make((string) config('erp.system'));
        if (! $adapter instanceof ErpCustomerSource) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        return $this->places($adapter->customers())->map(fn (array $place) => $this->compare($place));
    }

    /**
     * @param  list<string>  $keys
     *
     * @throws ErpAdapterException
     */
    public function import(User $actor, array $keys): void
    {
        $chosen = $this->preview()->pluck('place')->whereIn('key', $keys);

        DB::transaction(function () use ($actor, $chosen): void {
            foreach ($chosen as $place) {
                $this->link($place, $actor);
            }
        });
    }

    /**
     * @param  Place  $place
     * @return string what it was: linked, match or new; `inactive` when a new one is not in use in the ERP and was left out
     */
    public function link(array $place, ?User $actor, bool $activeOnly = false): string
    {
        $row = $this->compare($place); // now: an earlier row may have created or taken the match
        if ($activeOnly && $row['status'] === 'new' && ! $place['isActive']) {
            return 'inactive';
        }
        $this->linkCustomer($actor, $place);
        if ($row['status'] !== 'linked') {
            $this->linkLocation($actor, $place, $row['location']);
        }

        return $row['status'];
    }

    /**
     * Contact details of the ERP for fields that are still empty in DMS; what is filled in stays.
     *
     * @param  Place  $place
     */
    public function fillBlanks(array $place): bool
    {
        $erp = $place['customer'];
        $changed = false;
        $rows = [
            [Customer::query()->where('erp_partner_code', ErpPartnerLocations::key($place['partner']))->first(), ['contact_phone' => $this->cut($erp?->phone, 30), 'email' => $erp?->email, 'address' => $erp?->address]],
            [Location::query()->where('erp_partner_code', $place['key'])->first(), ['contact_name' => $this->cut($place['contactName'], 120), 'contact_phone' => $this->cut($place['contactPhone'], 30)]],
        ];
        foreach ($rows as [$model, $values]) {
            $missing = $model === null ? [] : array_filter($values, fn (?string $value, string $field) => $value !== null && trim((string) $model->getAttribute($field)) === '', ARRAY_FILTER_USE_BOTH);
            if ($missing !== []) {
                $model->forceFill($missing)->save();
                AuditLogger::record('erp.contact_filled', $model, null, ['code' => $model->code, 'fields' => array_keys($missing)]);
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * Before the orders of a page are imported: copy the customer and address of any order DMS does not know yet.
     *
     * @param  list<ErpDocument|ErpRejectedDocument>  $entries
     */
    public function copyMissing(ErpSourceAdapter $adapter, array $entries): void
    {
        if (! $adapter instanceof ErpCustomerSource) {
            return;
        }
        $places = null;
        foreach ($entries as $doc) {
            if (! $doc instanceof ErpDocument || $doc->isCancelled || $doc->isHandedOver() || $this->mapper->requestTypeCode($doc->docType) !== 'DLV' || ErpPartnerLocations::resolve($doc->partner) !== null) {
                continue;
            }
            if (! ErpPartnerLocations::hasAddress($doc->partner->address) && ErpPartnerLocations::of($doc->partner->code)->isNotEmpty()) {
                continue; // several places and the order does not say which
            }
            $places ??= $this->placesOrNone($adapter);
            try {
                $place = $this->placeOf($doc, $places);
                $same = $this->unlinked($place['name'])->first(fn (Location $l) => ErpPartnerLocations::normalise((string) $l->address) === ErpPartnerLocations::normalise((string) $place['address']));
                DB::transaction(function () use ($place, $same): void {
                    $this->linkCustomer(null, $place);
                    $this->linkLocation(null, $place, $same);
                });
            } catch (Throwable $e) {
                // The order still comes in, as a draft that asks for its location.
                Log::warning('ERP customer not copied', ['doc' => $doc->key(), 'exception' => $e::class]);
            }
        }
    }

    /** The orders matter more than the contact details: without the customer list the order's own name and address do. */
    private function placesOrNone(ErpCustomerSource $adapter): Collection
    {
        try {
            return $this->places($adapter->customers());
        } catch (ErpAdapterException $e) {
            Log::warning('ERP customer list not available', ['reason' => $e->reason]);

            return collect();
        }
    }

    /**
     * @param  Collection<int, Place>  $places
     * @return Place
     */
    private function placeOf(ErpDocument $doc, Collection $places): array
    {
        $partner = $doc->partner;
        $own = $places->filter(fn (array $p) => ErpPartnerLocations::key($p['partner']) === ErpPartnerLocations::key($partner->code));
        $hasAddress = ErpPartnerLocations::hasAddress($partner->address);
        $known = $hasAddress ? $own->firstWhere('key', ErpPartnerLocations::key($partner->code, $partner->address)) : ($own->count() === 1 ? $own->first() : null);
        if ($known !== null) {
            return ['isActive' => true] + $known; // an order uses it
        }
        $name = $partner->name ?? $partner->code;
        $isFirst = $own->isEmpty() && ErpPartnerLocations::of($partner->code)->isEmpty();

        return [
            'key' => ErpPartnerLocations::key($partner->code, $partner->address), 'partner' => $partner->code,
            'name' => $isFirst || ! $hasAddress ? $name : mb_substr($name.' - '.mb_substr(trim((string) preg_replace('/\s+/u', ' ', $partner->address)), 0, 60), 0, 200),
            'customer' => $own->first()['customer'] ?? null, 'address' => $hasAddress ? mb_substr($partner->address, 0, 1000) : null,
            'contactName' => null, 'contactPhone' => null, 'isActive' => true,
        ];
    }

    /**
     * @param  list<ErpCustomer>  $customers
     * @return Collection<int, Place>
     */
    private function places(array $customers): Collection
    {
        // Orders name the customer only, so customers with one name are one partner here.
        return collect($customers)->sortBy('id')->groupBy(fn (ErpCustomer $c) => ErpPartnerLocations::key($c->name))->flatMap(function (Collection $same): Collection {
            $places = $same->flatMap(function (ErpCustomer $c): array {
                $base = ['partner' => $c->name, 'customer' => $c];
                $own = $base + ['label' => null, 'address' => $c->address, 'contactName' => null, 'contactPhone' => $c->phone, 'isActive' => $c->isActive];
                $delivery = array_map(fn ($a) => $base + ['label' => $a->label, 'address' => $a->address, 'contactName' => $a->contactName, 'contactPhone' => $a->contactPhone ?? $c->phone, 'isActive' => $c->isActive && $a->isActive], $c->addresses);

                return [...$delivery, $own]; // an address listed twice keeps its label and contact
            });
            if ($places->contains(fn (array $p) => ErpPartnerLocations::hasAddress($p['address']))) {
                $places = $places->filter(fn (array $p) => ErpPartnerLocations::hasAddress($p['address']));
            }
            $places = $places->map(fn (array $p) => ['key' => ErpPartnerLocations::key($p['partner'], $p['address'])] + $p)->unique('key');

            return $places->map(fn (array $p) => ['name' => mb_substr($p['label'] !== null && $places->count() > 1 ? "{$p['partner']} - {$p['label']}" : $p['partner'], 0, 200)] + $p);
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * @param  Place  $place
     * @return array{place: Place, status: string, location: ?Location}
     */
    private function compare(array $place): array
    {
        $linked = Location::query()->where('erp_partner_code', $place['key'])->first()
            ?? (ErpPartnerLocations::hasAddress($place['address']) ? ErpPartnerLocations::of($place['partner'])->first(fn (Location $l) => ErpPartnerLocations::normalise((string) $l->address) === ErpPartnerLocations::normalise($place['address'])) : null);
        $match = $linked ?? $this->unlinked($place['name'])->first();

        return ['place' => $place, 'status' => $linked !== null ? 'linked' : ($match !== null ? 'match' : 'new'), 'location' => $match];
    }

    /** @return Collection<int, Location> customer places of that name which no ERP partner uses yet */
    private function unlinked(string $name): Collection
    {
        return Location::query()->whereNull('erp_partner_code')->whereIn('type', [LocationType::Customer->value, LocationType::ProjectSite->value])->orderBy('code')->get()
            ->filter(fn (Location $location) => ErpPartnerLocations::normalise($location->name) === ErpPartnerLocations::normalise($name))->values();
    }

    /** @param  Place  $place */
    private function linkCustomer(?User $actor, array $place): void
    {
        $key = ErpPartnerLocations::key($place['partner']);
        if (Customer::query()->where('erp_partner_code', $key)->exists()) {
            return;
        }
        $erp = $place['customer'];
        $customer = Customer::query()->whereNull('erp_partner_code')->orderBy('code')->get()
            ->first(fn (Customer $c) => ErpPartnerLocations::normalise($c->name) === ErpPartnerLocations::normalise($place['partner']))
            ?? (new Customer([
                'code' => FreeCode::for(Customer::class, $place['partner'], 'CUSTOMER'), 'name' => $place['partner'], 'address' => $erp === null ? $place['address'] : $erp->address,
                'contact_phone' => $this->cut($erp?->phone, 30), 'email' => $erp?->email, 'is_active' => $erp->isActive ?? true,
            ]))->forceFill(['created_by' => $actor?->id]);
        $customer->forceFill(['erp_partner_code' => $key, 'updated_by' => $actor->id ?? $customer->updated_by])->save();
        AuditLogger::record('erp.customer_linked', $customer, null, ['code' => $customer->code, 'erp_partner_code' => $key], $actor?->id);
    }

    /** @param  Place  $place */
    private function linkLocation(?User $actor, array $place, ?Location $existing): void
    {
        $location = $existing ?? (new Location([
            'code' => FreeCode::for(Location::class, $place['name'], 'CUSTOMER'), 'name' => $place['name'], 'type' => LocationType::Customer->value,
            'address' => $place['address'] ?? self::UNKNOWN, 'city' => self::UNKNOWN, 'region' => self::UNKNOWN,
            'contact_name' => $this->cut($place['contactName'], 120), 'contact_phone' => $this->cut($place['contactPhone'], 30), 'is_active' => $place['isActive'],
        ]))->forceFill(['source' => 'master', 'created_by' => $actor?->id]);
        $location->forceFill(['erp_partner_code' => $place['key'], 'updated_by' => $actor->id ?? $location->updated_by])->save();
        AuditLogger::record('erp.customer_location_linked', $location, null, ['code' => $location->code, 'erp_partner_code' => $place['key']], $actor?->id);
    }

    private function cut(?string $text, int $length): ?string
    {
        return $text === null ? null : mb_substr($text, 0, $length);
    }
}
