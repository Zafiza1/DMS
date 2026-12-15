<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;

/**
 * Picks the adapter by `config('erp.driver')` (ADR-0005 D1). Only the mock exists until OQ-7 is answered; `http` is
 * T-071 plus the later real connector. The mock-in-production guard (ERP_MOCK_IN_PRODUCTION) is T-071.
 */
class ErpAdapterResolver
{
    public function make(string $system): ErpSourceAdapter
    {
        if (config('erp.driver') !== 'mock') {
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
