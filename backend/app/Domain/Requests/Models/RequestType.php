<?php

namespace App\Domain\Requests\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RequestType extends Model
{
    use HasUuids;

    protected $fillable = ['code', 'name', 'requires_business_ref', 'is_active'];

    protected function casts(): array
    {
        return ['requires_business_ref' => 'boolean', 'is_active' => 'boolean'];
    }

    /** Which way the goods move for this type; null for a type without a fixed direction. */
    public function cargoDirection(): ?string
    {
        return match ($this->code) {
            'DLV' => 'outbound',
            'PUP', 'RET' => 'inbound',
            'MOV', 'TRF' => 'transfer',
            'SRV' => 'service',
            default => null,
        };
    }

    /**
     * The end of the route that is the company's own warehouse. A request only names the other end (where to deliver, or
     * where to fetch from); the warehouse comes from the ERP order or is chosen on the distribution plan.
     */
    public static function warehouseRole(?string $code): string
    {
        return in_array($code, ['PUP', 'RET'], true) ? 'delivery' : 'pickup';
    }
}
