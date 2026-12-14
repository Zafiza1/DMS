<?php

namespace App\Domain\Planning\Constraints;

use App\Support\Errors\ApiProblem;
use Illuminate\Support\Collection;

/** 422 `BUSINESS_RULE_VIOLATION` carrying the constraint engine's findings, shared by plan and plan-change actions. */
final class ConstraintRefusal
{
    /** @param  Collection<int, ConstraintViolation>  $violations */
    public static function throw(string $message, Collection $violations): never
    {
        $details = $violations->filter->isError()->map(fn (ConstraintViolation $v) => [
            'issue' => $v->code,
            'severity' => $v->severity->value,
            'message' => $v->message,
            'entity' => ['type' => $v->entityType, 'id' => $v->entityId, 'code' => $v->entityCode],
        ])->values()->all();

        // `message` and `validation` stay beside `error` so plan clients keep working (API-SPEC 4, existing versus new).
        throw ApiProblem::of('BUSINESS_RULE_VIOLATION', details: $details, extra: [
            'message' => $message,
            'validation' => self::summary($violations),
        ]);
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
