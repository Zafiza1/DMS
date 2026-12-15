<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Requests\Enums\RequestPriority;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-070: the ERP never sets priority (PC-08, Q-7); the full default mapping test with anomalies is T-072. */
class ErpPriorityTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    public function test_erp_cannot_set_urgent(): void
    {
        $this->setUpErp();
        $this->sync($this->setOf(
            new MockErpAdapter('ERP-A'),
            $this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00', ['priority' => 'urgent', 'urgent_reason' => 'tolong cepat sekali', 'is_emergency' => true]),
        ));

        $request = DistributionRequest::where('erp_doc_no', 'SO-1')->firstOrFail();
        $this->assertSame(RequestPriority::Normal, $request->priority);
        $this->assertSame(RequestPriority::Normal, $request->requested_priority);
        $this->assertNull($request->urgent_reason);
        $this->assertFalse($request->is_emergency);
    }
}
