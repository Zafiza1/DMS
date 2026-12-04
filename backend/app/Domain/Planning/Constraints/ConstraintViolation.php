<?php

namespace App\Domain\Planning\Constraints;

use App\Domain\Planning\Enums\RuleSeverity;

/** One finding of the constraint engine. Errors block submit/approve; warnings need acknowledgement (APR-0005 D-02). */
final readonly class ConstraintViolation
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public string $code,
        public RuleSeverity $severity,
        public string $message,
        public string $entityType,
        public ?string $entityId = null,
        public ?string $entityCode = null,
        public array $context = [],
    ) {}

    public static function error(string $code, string $message, string $entityType, ?string $entityId = null, ?string $entityCode = null, array $context = []): self
    {
        return new self($code, RuleSeverity::Error, $message, $entityType, $entityId, $entityCode, $context);
    }

    public static function warning(string $code, string $message, string $entityType, ?string $entityId = null, ?string $entityCode = null, array $context = []): self
    {
        return new self($code, RuleSeverity::Warning, $message, $entityType, $entityId, $entityCode, $context);
    }

    public function isError(): bool
    {
        return $this->severity === RuleSeverity::Error;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'severity' => $this->severity->value,
            'message' => $this->message,
            'entity' => ['type' => $this->entityType, 'id' => $this->entityId, 'code' => $this->entityCode],
            'context' => $this->context,
        ];
    }
}
