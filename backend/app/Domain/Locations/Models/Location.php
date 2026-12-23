<?php

namespace App\Domain\Locations\Models;

use App\Domain\Locations\Enums\LocationSource;
use App\Domain\Locations\Enums\LocationType;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master location (CR-05, FR-008; DATABASE-SCHEMA section 4). Deactivate, never hard-delete a used row.
 * Trust columns (`source`, `created_via_request_id`, `created_by`, `updated_by`, `migration_key`) are not mass
 * assignable: the services set them with forceFill from the actor and route (T-042 review, T-055).
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'code', 'name', 'type', 'address', 'city', 'region', 'latitude', 'longitude',
        'contact_name', 'contact_phone', 'time_window_start', 'time_window_end', 'access_notes',
        'is_active', 'erp_partner_code', 'company',
    ];

    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'source' => LocationSource::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function createdViaRequest(): BelongsTo
    {
        return $this->belongsTo(DistributionRequest::class, 'created_via_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected static function newFactory(): LocationFactory
    {
        return LocationFactory::new();
    }
}
