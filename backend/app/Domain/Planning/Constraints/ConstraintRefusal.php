<?php

namespace App\Domain\Planning\Constraints;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;

/** 422 response carrying the constraint engine's findings, shared by plan and plan-change actions. */
final class ConstraintRefusal
{
    /** @param  Collection<int, ConstraintViolation>  $violations */
    public static function throw(string $message, Collection $violations): never
    {
        throw new HttpResponseException(response()->json([
            'message' => $message,
            'validation' => self::summary($violations),
        ], 422));
    }

    /**
     * @param  Collection<int, ConstraintViolation>  $violations
     * @return array{errors: int, warnings: int, violations: list<array<string, mixed>>}
     */
    public static function summary(Collection $violations): array
    {
        return [
            'errors' => $violations->filter->isError()->count(),
            'warnings' => $violations->reject->isError()->count(),
            'violations' => $violations->map->toArray()->values()->all(),
        ];
    }
}
