<?php

namespace App\Domain\Integrations\Erp\Mapping;

use App\Domain\Identity\Models\Department;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpLine;
use App\Domain\Integrations\Erp\Dto\ErpRequestDraft;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestItem;
use App\Domain\Requests\Models\RequestLocation;
use App\Domain\Requests\Models\RequestType;
use App\Domain\Requests\Services\IntakeService;
use Illuminate\Support\Collection;

/**
 * `ErpDocument` to request columns, lines and stops by an explicit list (ADR-0005 D7: nothing is mass-assigned from
 * the ERP). Completeness is decided by the intake rules (`IntakeService::missingFields`) so an ERP draft and a
 * manual draft are held to one standard (FR-006b). Trust columns and priority are not set here: the ERP never
 * creates `urgent` (PC-08), the request starts `normal`.
 */
class ErpRequestMapper
{
    public function __construct(private readonly IntakeService $intake) {}

    /** The request type code for a document type, or null when the type is not mapped (config `erp.doc_types`). */
    public function requestTypeCode(string $docType): ?string
    {
        $code = config('erp.doc_types')[$docType] ?? null;

        return is_string($code) ? $code : null;
    }

    public function map(ErpDocument $document): ErpRequestDraft
    {
        $typeCode = (string) $this->requestTypeCode($document->docType);
        $type = RequestType::query()->where('code', $typeCode)->first();
        $department = $this->configured('erp.default_department_code') === null ? null
            : Department::query()->where('code', $this->configured('erp.default_department_code'))->first();
        $partner = ErpPartnerLocations::resolve($document->partner);
        $home = $this->configured('erp.home_location_code') === null ? null
            : Location::query()->where('code', $this->configured('erp.home_location_code'))->first();

        $attributes = [
            'request_type_id' => $type?->id,
            'department_id' => $department?->id,
            'business_ref_type' => $document->docType,
            'business_ref_no' => $document->docNo,
            'requester_name' => $document->createdBy ?? (string) config('erp.requester_name', 'ERP'),
            'channel' => 'other',
            'channel_ref' => mb_substr($document->system.' '.$document->docType.' '.$document->docNo, 0, 120),
            'needed_by' => $document->neededBy,
            'description' => $document->remarks,
        ];

        $items = array_map(fn (ErpLine $line) => [
            'description' => $line->description, 'item_code' => $line->itemCode, 'qty' => $line->qty, 'uom' => $line->uom, 'weight_kg' => $line->weightKg,
        ], $document->lines);

        // A delivery (SO) leaves the company's site for the customer; a pickup (PO) goes the other way. The warehouses the
        // ERP names come before the configured one; one that is not linked stays an open stop for a person to fill in.
        $isPickup = $typeCode === 'PUP';
        $ownRole = $isPickup ? 'delivery' : 'pickup';
        $own = $document->warehouseCodes === []
            ? [$this->stop($ownRole, $home, 'Lokasi sendiri')]
            : $this->warehouses($document)->map(fn (?Location $warehouse, string $code) => $this->stop($ownRole, $warehouse, $code))->values()->all();
        $other = [$this->stop($isPickup ? 'pickup' : 'delivery', $partner, $document->partner->name ?? $document->partner->code)];
        $stops = $isPickup ? [...$other, ...$own] : [...$own, ...$other];

        $missing = $this->missing($attributes, $items, $stops, $type);

        return new ErpRequestDraft($attributes, $items, $stops, $missing);
    }

    /** @return Collection<string, ?Location> by ERP warehouse code, in the ERP's order; null when the warehouse is not linked */
    public function warehouses(ErpDocument $document): Collection
    {
        $linked = Location::query()->where('type', LocationType::Warehouse->value)->whereIn('erp_partner_code', $document->warehouseCodes)->get()->keyBy('erp_partner_code');

        return collect($document->warehouseCodes)->mapWithKeys(fn (string $code) => [$code => $linked->get($code)]);
    }

    /** @return array<string, mixed> */
    private function stop(string $role, ?Location $location, string $fallbackName): array
    {
        return [
            'role' => $role,
            'location_id' => $location?->id,
            'location_name' => $location?->name ?? mb_substr($fallbackName, 0, 200),
            'address' => $location?->address,
            'lat' => $location?->latitude,
            'lng' => $location?->longitude,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $stops
     * @return list<string>
     */
    private function missing(array $attributes, array $items, array $stops, ?RequestType $type): array
    {
        $request = new DistributionRequest(['department_id' => $attributes['department_id'], 'requester_name' => $attributes['requester_name'], 'channel' => $attributes['channel']]);
        $request->setRelation('requestType', $type);
        $request->setRelation('items', (new RequestItem)->newCollection(array_map(fn (array $i) => new RequestItem($i), $items)));
        $request->setRelation('locations', (new RequestLocation)->newCollection(array_map(fn (array $s) => new RequestLocation($s), $stops)));
        $missing = $this->intake->missingFields($request);
        if ($attributes['request_type_id'] === null) {
            $missing[] = 'request_type_id';
        }

        return $missing;
    }

    private function configured(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
