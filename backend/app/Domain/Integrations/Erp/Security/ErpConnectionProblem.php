<?php

namespace App\Domain\Integrations\Erp\Security;

use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;

/** Business refusals of the connection settings API (API-SPEC 5.8) with stable catalogue codes. */
class ErpConnectionProblem extends ApiProblem
{
    /** 422 VALIDATION_FAILED with the issue naming why the `base_url` is refused. */
    public static function urlRejected(ErpUrlRejected $e): self
    {
        $issue = match ($e->reason) {
            ErpUrlRejected::HOST_NOT_ALLOWED, ErpUrlRejected::BLOCKED_ADDRESS, ErpUrlRejected::UNRESOLVABLE => self::hostNotAllowed(),
            ErpUrlRejected::PORT_NOT_ALLOWED => self::portNotAllowed(),
            default => self::urlInsecure(),
        };

        return $issue;
    }

    private static function hostNotAllowed(): self
    {
        $message = ErrorCatalogue::message('HOST_NOT_ALLOWED');

        return new self(422, 'VALIDATION_FAILED', ErrorCatalogue::message('VALIDATION_FAILED'), [['field' => 'base_url', 'issue' => 'HOST_NOT_ALLOWED', 'message' => $message]]);
    }

    private static function portNotAllowed(): self
    {
        $message = ErrorCatalogue::message('PORT_NOT_ALLOWED');

        return new self(422, 'VALIDATION_FAILED', ErrorCatalogue::message('VALIDATION_FAILED'), [['field' => 'base_url', 'issue' => 'PORT_NOT_ALLOWED', 'message' => $message]]);
    }

    private static function urlInsecure(): self
    {
        $message = ErrorCatalogue::message('URL_INSECURE');

        return new self(422, 'VALIDATION_FAILED', ErrorCatalogue::message('VALIDATION_FAILED'), [['field' => 'base_url', 'issue' => 'URL_INSECURE', 'message' => $message]]);
    }

    /** 422: a changed host needs a new secret in the same request (the old one is discarded, never carried over). */
    public static function secretRequired(): self
    {
        return self::of('SECRET_REQUIRED_FOR_NEW_HOST', details: [
            ['field' => 'secret', 'issue' => 'SECRET_REQUIRED_FOR_NEW_HOST', 'message' => ErrorCatalogue::message('SECRET_REQUIRED_FOR_NEW_HOST')],
        ]);
    }
}
