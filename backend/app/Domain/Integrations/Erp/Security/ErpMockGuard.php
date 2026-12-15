<?php

namespace App\Domain\Integrations\Erp\Security;

use App\Support\Errors\ApiProblem;

/**
 * Production guard (ADR-0005 D9, T-070 review F6). Fails closed: whenever `APP_ENV=production` and the driver is the
 * mock (including the default when `ERP_DRIVER` is unset), the mock is refused unless `ERP_ALLOW_MOCK_IN_PRODUCTION`
 * is explicitly true for the pre-go-live demo.
 */
class ErpMockGuard
{
    public static function violated(): bool
    {
        return app()->environment('production')
            && config('erp.driver') === 'mock'
            && config('erp.allow_mock_in_production') !== true;
    }

    /** @throws ApiProblem 403 ERP_MOCK_IN_PRODUCTION */
    public static function assertAllowed(): void
    {
        if (self::violated()) {
            throw ApiProblem::of('ERP_MOCK_IN_PRODUCTION');
        }
    }
}
