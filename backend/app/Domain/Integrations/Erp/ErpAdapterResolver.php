<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Integrations\Erp\Security\ErpMockGuard;
use App\Domain\Integrations\Erp\Security\GuardedErpHttp;
use App\Domain\Integrations\Erp\Stockwise\StockwiseAdapter;
use App\Domain\Integrations\Models\ErpConnection;

/**
 * Picks the adapter by `config('erp.driver')` (ADR-0005 D1): `http` is STOCKWISE over the saved connection, `mock` the
 * fixture ERP. The mock-in-production guard (T-071) runs first.
 */
class ErpAdapterResolver
{
    public function make(string $system): ErpSourceAdapter
    {
        ErpMockGuard::assertAllowed();

        // The system name becomes part of a file path: whitelist it (review F6).
        if (config('erp.driver') === 'http') {
            $connection = ErpConnection::query()->where('system', $system)->first();
            if ($connection === null) {
                throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
            }

            return new StockwiseAdapter($connection, app(GuardedErpHttp::class));
        }
        if (config('erp.driver') !== 'mock' || preg_match('/\A[A-Za-z0-9._-]{1,40}\z/', $system) !== 1 || str_contains($system, '..')) {
            throw ErpAdapterException::because(ErpAdapterException::UNREACHABLE);
        }

        $adapter = new MockErpAdapter($system);
        $file = rtrim((string) config('erp.mock_path'), '/'.chr(92)).DIRECTORY_SEPARATOR.$system.'.json';
        if (is_file($file)) {
            $adapter->load($file);
        }

        return $adapter;
    }
}
