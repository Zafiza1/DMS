<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\RuleSeverity;
use App\Domain\Requests\Enums\CargoClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * An active rule forbids two cargo classes on the same trip (FR-013).
 * Pairs are stored unordered with class_a < class_b; use forPair() to look one up.
 */
class CargoCompatibilityRule extends Model
{
    use HasUuids;

    protected $fillable = ['class_a', 'class_b', 'severity', 'is_active', 'is_provisional', 'note', 'updated_by'];

    protected function casts(): array
    {
        return [
            'class_a' => CargoClass::class,
            'class_b' => CargoClass::class,
            'severity' => RuleSeverity::class,
            'is_active' => 'boolean',
            'is_provisional' => 'boolean',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopeForPair(Builder $query, CargoClass $first, CargoClass $second): void
    {
        $pair = [$first->value, $second->value];
        sort($pair);

        $query->where('class_a', $pair[0])->where('class_b', $pair[1]);
    }
}
