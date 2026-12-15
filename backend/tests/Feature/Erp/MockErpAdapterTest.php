<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Dto\ErpCursor;
use App\Domain\Integrations\Erp\Dto\ErpDocument;
use App\Domain\Integrations\Erp\Dto\ErpRejectedDocument;
use App\Domain\Integrations\Erp\Exceptions\ErpAdapterException;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** T-070: the fixture-based mock behaves like a "changed since" ERP query (ADR-0005 D1). */
class MockErpAdapterTest extends TestCase
{
    private function adapter(string $fixture): MockErpAdapter
    {
        return MockErpAdapter::fromFile('ERP-A', base_path('tests/Fixtures/erp/'.$fixture.'.json'));
    }

    public function test_serves_documents_in_order_with_rejected_ones_in_place(): void
    {
        $page = $this->adapter('mixed-page')->fetchChanges(null, 100);

        $this->assertCount(3, $page->entries);
        $this->assertInstanceOf(ErpDocument::class, $page->entries[0]);
        $this->assertInstanceOf(ErpRejectedDocument::class, $page->entries[1]);
        $this->assertInstanceOf(ErpDocument::class, $page->entries[2]);
        $this->assertFalse($page->hasMore);
        $this->assertSame('SO:SO-3003', $page->nextCursor->docKey);
    }

    public function test_cursor_filter_and_page_limit(): void
    {
        $adapter = $this->adapter('run1');

        $first = $adapter->fetchChanges(null, 3);
        $this->assertCount(3, $first->entries);
        $this->assertTrue($first->hasMore);

        $next = $adapter->fetchChanges($first->nextCursor, 100);
        $this->assertCount(5, $next->entries);
        $this->assertSame('SO:SO-1002', $first->nextCursor->docKey);

        $none = $adapter->fetchChanges(new ErpCursor(CarbonImmutable::parse('2026-12-15 23:00:00'), ''), 100);
        $this->assertSame([], $none->entries);
        $this->assertFalse($none->hasMore);
    }

    public function test_page_is_never_above_100(): void
    {
        $docs = [];
        for ($i = 0; $i < 130; $i++) {
            $docs[] = ['doc_type' => 'SO', 'doc_no' => "SO-$i", 'revision' => 1, 'changed_at' => CarbonImmutable::parse('2026-12-01')->addMinutes($i)->toIso8601String(),
                'partner' => ['code' => 'C'], 'lines' => [['description' => 'a', 'qty' => 1, 'uom' => 'pcs']]];
        }
        $adapter = new MockErpAdapter('ERP-A');
        $adapter->load(['documents' => $docs]);

        $page = $adapter->fetchChanges(null, 5000);

        $this->assertCount(100, $page->entries);
        $this->assertTrue($page->hasMore);
    }

    public function test_scripted_failures(): void
    {
        $adapter = $this->adapter('unreachable');

        foreach (['unreachable' => 'ERP_UNREACHABLE', 'timeout' => 'ERP_TIMEOUT', 'auth' => 'ERP_AUTH_FAILED'] as $script => $code) {
            $adapter->load(['fail' => $script, 'documents' => []]);
            try {
                $adapter->ping();
                $this->fail('expected failure');
            } catch (ErpAdapterException $e) {
                $this->assertSame($code, $e->reason);
                $this->assertSame($code, $e->getMessage());
            }
        }
    }
}
