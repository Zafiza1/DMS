<?php

namespace App\Domain\Requests\Services;

use App\Domain\Requests\Models\DistributionRequest;
use App\Support\Language\Language;

/** What a person reads for the field names of `IntakeService::missingFields`; the names themselves stay in `details` and `data`. */
final class MissingFieldText
{
    private const NAMES = [
        'department_id' => ['departemen', 'department'],
        'requester_name' => ['nama pemohon', 'requester name'],
        'request_type_id' => ['jenis permintaan', 'request type'],
        'items' => ['barang muatan', 'cargo items'],
        'locations' => ['titik rute (minimal 2)', 'route stops (at least 2)'],
    ];

    private const ROLES = ['pickup' => ['ambil di', 'pick up at'], 'delivery' => ['kirim ke', 'deliver to']];

    /** Items and stops are named when the request has them loaded, otherwise by number only; an unknown field shows as it is. */
    public static function of(string $field, ?DistributionRequest $request): string
    {
        if (preg_match('/\A(items|locations)\.(\d+)\.(qty|uom|location_id)\z/', $field, $m) !== 1) {
            return isset(self::NAMES[$field]) ? Language::pick(...self::NAMES[$field]) : $field;
        }
        $row = $request?->relationLoaded($m[1]) ? $request->getRelation($m[1])->values()->get((int) $m[2]) : null;
        $number = (int) $m[2] + 1;
        [$what, $name] = $m[1] === 'items'
            ? [($m[3] === 'qty' ? Language::pick('jumlah barang', 'quantity of item') : Language::pick('satuan barang', 'unit of item'))." {$number}", $row?->description]
            : [Language::pick("lokasi titik {$number}", "location of stop {$number}"), blank($row?->location_name) ? null : trim((isset(self::ROLES[$row->role]) ? Language::pick(...self::ROLES[$row->role]) : '').' '.$row->location_name)];

        return blank($name) ? $what : "{$what} ({$name})";
    }

    /** @param list<string> $fields */
    public static function list(array $fields, ?DistributionRequest $request): string
    {
        return implode(', ', array_map(fn (string $field) => self::of($field, $request), $fields));
    }
}
