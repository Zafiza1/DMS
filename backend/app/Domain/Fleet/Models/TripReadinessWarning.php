<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\ReadinessResourceType;
use App\Domain\Planning\Models\Trip;
use App\Models\Concerns\StoresDateTimesInUtc;
use Database\Factories\TripReadinessWarningFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Daily re-check warning of a trip (FR-025b, DATABASE-SCHEMA 5.6). One open row per trip, resource, code and
 * document (`uq_trw_open`). No created_at/updated_at: `raised_at` and `resolved_at` are the lifecycle.
 */
class TripReadinessWarning extends Model
{
    /** @use HasFactory<TripReadinessWarningFactory> */
    use HasFactory, HasUuids;

    use StoresDateTimesInUtc;

    public $timestamps = false;

    protected $fillable = ['trip_id', 'resource_type', 'resource_id', 'code', 'document', 'expires_on', 'raised_at', 'resolved_at'];

    protected function casts(): array
    {
        return [
            'resource_type' => ReadinessResourceType::class,
            'expires_on' => 'date',
            'raised_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    protected static function newFactory(): TripReadinessWarningFactory
    {
        return TripReadinessWarningFactory::new();
    }
}
