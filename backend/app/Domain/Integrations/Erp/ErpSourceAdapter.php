<?php

namespace App\Domain\Integrations\Erp;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;

/**
 * The anti-corruption boundary to the ERP (ADR-0005 D1, ADR-0003). The sync engine knows only this interface and
 * the DTOs; every ERP-specific name, URL and payload shape stays inside an implementation (the fixture-based
 * `MockErpAdapter` now, an HTTP adapter after OQ-7 is answered).
 */
interface ErpSourceAdapter
{
    /**
     * Documents changed after the cursor, ascending by `changedAt` (ties by document key), at most `$limit` entries
     * (never above 100). A document that fails payload validation comes back as an `ErpRejectedDocument` entry in its
     * place so one bad document never hides its neighbours.
     *
     * @throws ErpAdapterException when the ERP cannot be read (unreachable, timeout, authentication)
     */
    public function fetchChanges(?ErpCursor $since, int $limit): ErpPage;

    /**
     * Cheap reachability and authentication check.
     *
     * @throws ErpAdapterException
     */
    public function ping(): void;
}
