<?php

namespace Tests\Feature\Erp;

use App\Domain\Integrations\Erp\Sync\ErpRunRegistry;
use App\Domain\Integrations\Models\ErpSyncRunItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-070: the run log keeps counts, codes and field names, never payload (ADR-0005 D7, D8). */
class ErpRunLogTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    public function test_log_holds_no_payload_and_only_closed_texts(): void
    {
        $this->setUpErp();
        $run = $this->sync($this->erpMock('run1'));
        $adapterDown = $this->sync($this->erpMock('unreachable'));

        $dump = json_encode([
            DB::table('erp_sync_runs')->get(), DB::table('erp_sync_run_items')->get(), DB::table('erp_sync_failures')->get(),
        ]);
        foreach (['Semen', 'Pipa', 'catatan', 'Partner CUST', 'must be ignored', 'CUST-001', 'CUST-UNKNOWN'] as $payloadValue) {
            $this->assertStringNotContainsString($payloadValue, $dump);
        }

        $failed = ErpSyncRunItem::where('run_id', $run->id)->where('outcome', 'failed')->firstOrFail();
        $this->assertEqualsCanonicalizing(['doc_no', 'lines.*.qty'], $failed->field_names);
        $this->assertSame('PAYLOAD_INVALID', $failed->reason_code);
        $this->assertSame(8, $run->items()->count());
        $this->assertSame(ErpRunRegistry::MESSAGES['ERP_UNREACHABLE'], $adapterDown->error_message);
        $this->assertContains($adapterDown->error_message, ErpRunRegistry::MESSAGES);
    }
}
