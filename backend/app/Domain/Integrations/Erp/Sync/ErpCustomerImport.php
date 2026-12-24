<?php

namespace App\Domain\Integrations\Erp\Sync;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Integrations\Erp\Dto\ErpCustomer;
use App\Domain\Integrations\Erp\Dto\ErpCustomerAddress;
use App\Domain\Integrations\Erp\ErpAdapterResolver;
use App\Domain\Integrations\Erp\ErpCustomerSource;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPartnerLocations;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\MasterData\Models\Customer;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * ERP customers into the customer master, and each of their delivery addresses into the location master. A person picks
 * the addresses; a record with the same name is linked, any other is created. What DMS already holds is never changed.
 */
class ErpCustomerImport
{
    private const UNKNOWN = 'Belum diisi';

    public function __construct(private readonly ErpAdapterResolver $adapters) {}

    /**
     * One row per place: the customer's own address and each delivery address.
     *
     * @return Collection<int, array{key: string, name: string, customer: ErpCustomer, address: ?ErpCustomerAddress, isActive: bool, status: string, location: ?Location}>
     *                                                                                                                                                                     status: linked, match (same name in DMS) or new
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
        $chosen = $this->preview()->whereIn('key', $keys);

        DB::transaction(function () use ($actor, $chosen): void {
            foreach ($chosen as $row) {
                $this->linkCustomer($actor, $row['customer']);
                $row = $this->compare($row); // again: an earlier row may have created or taken the match
                if ($row['status'] !== 'linked') {
                    $this->linkLocation($actor, $row);
                }
            }
        });
    }

    /**
     * @param  list<ErpCustomer>  $customers
     * @return Collection<int, array{key: string, name: string, customer: ErpCustomer, address: ?ErpCustomerAddress, isActive: bool}>
     */
    private function places(array $customers): Collection
    {
        // Orders name the customer only, so customers with one name are one partner here.
        return collect($customers)->sortBy('id')->groupBy(fn (ErpCustomer $c) => ErpPartnerLocations::key($c->name))->flatMap(function (Collection $same): Collection {
            $places = $same->flatMap(fn (ErpCustomer $c) => array_map(fn (ErpCustomerAddress $a) => ['customer' => $c, 'address' => $a], $c->addresses));
            // Orders are also sent to the customer's own address: a place too, unless it is one of the delivery addresses.
            $known = $places->map(fn (array $p) => ErpPartnerLocations::normalise($p['address']->address));
            $main = $same->first(fn (ErpCustomer $c) => $c->address !== null) ?? $same->first();
            if ($places->isEmpty() || ($main->address !== null && ! $known->contains(ErpPartnerLocations::normalise($main->address)))) {
                $places->prepend(['customer' => $main, 'address' => null]);
            }

            return $places->map(fn (array $p) => $p + [
                'key' => ErpPartnerLocations::key($p['customer']->name, $p['address']?->id),
                'name' => mb_substr($p['address'] !== null && $places->count() > 1 ? "{$p['customer']->name} - {$p['address']->label}" : $p['customer']->name, 0, 200),
                'isActive' => $p['customer']->isActive && ($p['address']?->isActive ?? true),
            ]);
        })->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    /**
     * @param  array{key: string, name: string, customer: ErpCustomer, address: ?ErpCustomerAddress, isActive: bool}  $place
     * @return array{key: string, name: string, customer: ErpCustomer, address: ?ErpCustomerAddress, isActive: bool, status: string, location: ?Location}
     */
    private function compare(array $place): array
    {
        $linked = Location::query()->where('erp_partner_code', $place['key'])->first();
        $match = $linked ?? Location::query()->whereNull('erp_partner_code')->whereIn('type', [LocationType::Customer->value, LocationType::ProjectSite->value])->orderBy('code')->get()
            ->first(fn (Location $location) => ErpPartnerLocations::normalise($location->name) === ErpPartnerLocations::normalise($place['name']));

        return ['status' => $linked !== null ? 'linked' : ($match !== null ? 'match' : 'new'), 'location' => $match] + $place;
    }

    private function linkCustomer(User $actor, ErpCustomer $erp): void
    {
        $key = ErpPartnerLocations::key($erp->name);
        if (Customer::query()->where('erp_partner_code', $key)->exists()) {
            return;
        }
        $customer = Customer::query()->whereNull('erp_partner_code')->orderBy('code')->get()
            ->first(fn (Customer $c) => ErpPartnerLocations::normalise($c->name) === ErpPartnerLocations::normalise($erp->name))
            ?? (new Customer([
                'code' => FreeCode::for(Customer::class, $erp->name, 'CUSTOMER'), 'name' => $erp->name, 'address' => $erp->address,
                'contact_phone' => $this->cut($erp->phone, 30), 'email' => $erp->email, 'is_active' => $erp->isActive,
            ]))->forceFill(['created_by' => $actor->id]);
        $customer->forceFill(['erp_partner_code' => $key, 'updated_by' => $actor->id])->save();
        AuditLogger::record('erp.customer_linked', $customer, null, ['code' => $customer->code, 'erp_partner_code' => $key], $actor->id);
    }

    /** @param  array{key: string, name: string, customer: ErpCustomer, address: ?ErpCustomerAddress, isActive: bool, location: ?Location}  $row */
    private function linkLocation(User $actor, array $row): void
    {
        $address = $row['address'];
        $location = $row['location'] ?? (new Location([
            'code' => FreeCode::for(Location::class, $row['name'], 'CUSTOMER'), 'name' => $row['name'], 'type' => LocationType::Customer->value,
            'address' => $address?->address ?? $row['customer']->address ?? self::UNKNOWN, 'city' => self::UNKNOWN, 'region' => self::UNKNOWN,
            'contact_name' => $this->cut($address?->contactName, 120), 'contact_phone' => $this->cut($address?->contactPhone ?? $row['customer']->phone, 30),
            'is_active' => $row['isActive'],
        ]))->forceFill(['source' => 'master', 'created_by' => $actor->id]);
        $location->forceFill(['erp_partner_code' => $row['key'], 'updated_by' => $actor->id])->save();
        AuditLogger::record('erp.customer_location_linked', $location, null, ['code' => $location->code, 'erp_partner_code' => $row['key']], $actor->id);
    }

    private function cut(?string $text, int $length): ?string
    {
        return $text === null ? null : mb_substr($text, 0, $length);
    }
}
