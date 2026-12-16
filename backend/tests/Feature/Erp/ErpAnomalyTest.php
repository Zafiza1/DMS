<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Requests\Enums\RequestStatus;
use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-072, PC-07: anomaly hints are a warning, never a block, and carry reason codes only. */
class ErpAnomalyTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    private function reasons(string $no): array
    {
        $w = DistributionRequest::where('erp_doc_no', $no)->firstOrFail()->warnings()->where('code', 'ERP_ANOMALY')->where('status', 'open')->first();

        return $w === null ? [] : $w->data['reasons'];
    }

    public function test_thresholds_new_partner_and_unknown_location(): void
    {
        $this->setUpErp();
        $this->sync($this->setOf(
            new MockErpAdapter('ERP-A'),
            $this->erpDoc('SO', 'SO-1', 1, '2026-12-15T05:00:00+00:00'),
            $this->erpDoc('SO', 'SO-2', 1, '2026-12-15T05:01:00+00:00'),
            $this->erpDoc('SO', 'SO-3', 1, '2026-12-15T05:02:00+00:00', ['lines' => [['description' => 'Besi', 'qty' => 20000, 'uom' => 'pcs', 'weight_kg' => 90000]]]),
            $this->erpDoc('SO', 'SO-4', 1, '2026-12-15T05:03:00+00:00', ['partner' => ['code' => 'CUST-NOPE', 'name' => 'Nobody']]),
        ));

        $this->assertSame(['NEW_PARTNER'], $this->reasons('SO-1'));
        $this->assertSame([], $this->reasons('SO-2'), 'the partner is known after the first document');
        $this->assertSame(['WEIGHT_ABOVE_THRESHOLD', 'QTY_ABOVE_THRESHOLD'], $this->reasons('SO-3'));
        $this->assertSame(['UNKNOWN_LOCATION'], $this->reasons('SO-4'));
        // A hint, not a block: the complete document is still in review.
        $this->assertSame(RequestStatus::InReview, DistributionRequest::where('erp_doc_no', 'SO-3')->firstOrFail()->status);
    }

    public function test_the_hint_resolves_when_a_revision_is_normal(): void
    {
        $this->setUpErp();
        $big = ['lines' => [['description' => 'Besi', 'qty' => 5, 'uom' => 'pcs', 'weight_kg' => 90000]]];
        $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-5', 1, '2026-12-15T05:00:00+00:00', $big), $this->erpDoc('SO', 'SO-6', 1, '2026-12-15T05:00:30+00:00')));
        $this->assertContains('WEIGHT_ABOVE_THRESHOLD', $this->reasons('SO-5'));

        $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-5', 2, '2026-12-15T05:10:00+00:00')));
        $this->assertSame([], $this->reasons('SO-5'));
    }
}
