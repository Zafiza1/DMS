<?php

namespace App\Domain\Planning\Models;

use App\Domain\Planning\Enums\RuleSeverity;
use App\Domain\Requests\Enums\CargoClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether two different cargo classes may share a trip (FR-013).
 * The table is a complete pair matrix and fails closed: use allows(), which treats a
 * missing pair (e.g. a newly added class) as forbidden. Pairs are normalised to class_a < class_b.
 */
class CargoCompatibilityRule extends Model
{
    use HasUuids;

    protected $fillable = ['class_a', 'class_b', 'is_allowed', 'severity', 'is_provisional', 'note', 'updated_by'];

    protected function casts(): array
    {
        return [
            'class_a' => CargoClass::class,
            'class_b' => CargoClass::class,
            'severity' => RuleSeverity::class,
            'is_allowed' => 'boolean',
            'is_provisional' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $rule): void {
            $a = $rule->class_a instanceof CargoClass ? $rule->class_a->value : $rule->class_a;
            $b = $rule->class_b instanceof CargoClass ? $rule->class_b->value : $rule->class_b;

            if (strcmp($a, $b) > 0) {
                [$rule->class_a, $rule->class_b] = [$b, $a];
            }
        });
    }

    /** Fail-closed check: same class always mixes; a different pair needs an explicit allowed row. */
    public static function allows(CargoClass $first, CargoClass $second): bool
    {
        if ($first === $second) {
            return true;
        }

        return static::query()->forPair($first, $second)->where('is_allowed', true)->exists();
    }

    /** @param  Builder<self>  $query */
    public function scopeForPair(Builder $query, CargoClass $first, CargoClass $second): void
    {
        $pair = [$first->value, $second->value];
        sort($pair);

        $query->where('class_a', $pair[0])->where('class_b', $pair[1]);
    }
}
