<?php

namespace App\Domain\MasterData\Models;

use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Master customer: who DMS delivers to or picks up from. Delivery points stay in `locations`; a customer is the party.
 * Deactivate, never delete. `created_by` and `updated_by` are set by MasterRecordService, never from input.
 */
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['code', 'name', 'contact_name', 'contact_phone', 'email', 'address', 'city', 'region', 'erp_partner_code', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function newFactory(): CustomerFactory
    {
        return CustomerFactory::new();
    }
}
