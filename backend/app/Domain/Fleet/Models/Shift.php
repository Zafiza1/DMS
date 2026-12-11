<?php

namespace App\Domain\Fleet\Models;

use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Shift catalogue (DATABASE-SCHEMA 6). `trips.shift` stays a plain label, checked against this table by the
 * plan validator. Times are `H:i:s` strings; a shift whose end is not after its start crosses midnight.
 */
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['code', 'label', 'starts_at', 'ends_at', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function crossesMidnight(): bool
    {
        return strcmp(substr((string) $this->ends_at, 0, 8), substr((string) $this->starts_at, 0, 8)) <= 0;
    }

    protected static function newFactory(): ShiftFactory
    {
        return ShiftFactory::new();
    }
}
