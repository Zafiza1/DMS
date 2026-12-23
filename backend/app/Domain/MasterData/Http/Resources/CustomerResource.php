<?php

namespace App\Domain\MasterData\Http\Resources;

use App\Domain\MasterData\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'contactName' => $this->contact_name,
            'contactPhone' => $this->contact_phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'region' => $this->region,
            'erpPartnerCode' => $this->erp_partner_code,
            'notes' => $this->notes,
            'isActive' => $this->is_active,
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
