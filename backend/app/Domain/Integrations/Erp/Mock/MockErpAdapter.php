<?php

namespace App\Domain\Integrations\Erp\Mock;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpPage;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\ErpSourceAdapter;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mapping\ErpPayloadMapper;
use JsonException;

/**
 * Fixture-based ERP (ADR-0005 D1): no network, no clock, no randomness. A fixture set is a JSON file
 * `{"fail": null|"unreachable"|"timeout"|"auth", "documents": [<ERP payload>, ...]}` read from
 * `tests/Fixtures/erp/` in tests and `storage/app/erp-mock/` in dev. The documents are served in the order written
 * (a fixture can script an out-of-order page on purpose); the cursor filter and the page limit behave like a real
 * "changed since" query. Stateful per set: `load()` swaps the set between runs ("run 1 returns revision 1, run 2
 * returns revision 2").
 */
class MockErpAdapter implements ErpSourceAdapter
{
    public const MAX_PAGE = 100;

    private const FAILURES = [
        'unreachable' => ErpAdapterException::UNREACHABLE,
        'timeout' => ErpAdapterException::TIMEOUT,
        'auth' => ErpAdapterException::AUTH_FAILED,
    ];

    /** @var array{fail: ?string, documents: list<array<string, mixed>>} */
    private array $set = ['fail' => null, 'documents' => []];

    public function __construct(private readonly string $system, private readonly ErpPayloadMapper $mapper = new ErpPayloadMapper) {}

    /** Read a fixture set from a JSON file. */
    public static function fromFile(string $system, string $path): self
    {
        $adapter = new self($system);
        $adapter->load($path);

        return $adapter;
    }

    /** Swap the served set; accepts a file path or an already decoded array. */
    public function load(string|array $set): void
    {
        if (is_string($set)) {
            try {
                $set = json_decode((string) file_get_contents($set), true, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                throw ErpAdapterException::because(ErpAdapterException::PAYLOAD_INVALID);
            }
        }
        $this->set = ['fail' => $set['fail'] ?? null, 'documents' => array_values($set['documents'] ?? [])];
    }

    public function ping(): void
    {
        $this->failIfScripted();
    }

    public function fetchChanges(?ErpCursor $since, int $limit): ErpPage
    {
        $this->failIfScripted();
        $limit = max(1, min($limit, self::MAX_PAGE));

        // Rejected documents inherit the position of the entry before them so the cursor filter keeps them in place.
        $entries = [];
        $position = null;
        foreach ($this->set['documents'] as $payload) {
            $entry = $this->mapper->map($this->system, is_array($payload) ? $payload : []);
            $at = $entry->changedAt ?? $position;
            if ($entry->changedAt !== null) {
                $position = $entry->changedAt;
            }
            if ($since === null || $at === null || $since->isBefore($at, $this->keyOf($entry))) {
                $entries[] = $entry;
            }
        }

        $page = array_slice($entries, 0, $limit);
        $next = null;
        foreach ($page as $entry) {
            if ($entry->changedAt !== null) {
                $next = new ErpCursor($entry->changedAt, $this->keyOf($entry));
            }
        }

        return new ErpPage($page, $next ?? $since, count($entries) > $limit);
    }

    private function keyOf(ErpDocument|ErpRejectedDocument $entry): string
    {
        return $entry->key();
    }

    private function failIfScripted(): void
    {
        $fail = $this->set['fail'] ?? null;
        if ($fail !== null) {
            throw ErpAdapterException::because(self::FAILURES[$fail] ?? ErpAdapterException::UNREACHABLE);
        }
    }
}
