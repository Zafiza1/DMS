<?php

namespace Tests\Feature\Erp;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Mock\MockErpAdapter;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-072 closes T-070 review F4 (cancel vs revision) and F5 (in-app notification of ERP_REVISION_AVAILABLE). */
class ErpFollowUpTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    public function test_f4_older_or_already_warned_cancel_raises_nothing_again(): void
    {
        $this->setUpErp();
        $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-9', 3, '2026-12-15T05:00:00+00:00')));
        $request = DistributionRequest::where('erp_doc_no', 'SO-9')->firstOrFail();

        $cancelled = fn (int $rev, string $at) => $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-9', $rev, $at, ['cancelled' => true])));
        $this->assertSame(1, $cancelled(2, '2026-12-15T05:20:00+00:00')->docs_skipped, 'older replay');
        $this->assertSame(0, $request->warnings()->where('code', 'ERP_DOCUMENT_CANCELLED')->count());

        $this->assertSame(1, $cancelled(3, '2026-12-15T05:30:00+00:00')->docs_warned);
        $request->warnings()->where('code', 'ERP_DOCUMENT_CANCELLED')->update(['status' => 'resolved', 'resolved_at' => now()]);

        // Resolved by an Admin: the same revision read again inside the overlap must not re-raise.
        $this->assertSame(1, $cancelled(3, '2026-12-15T05:31:00+00:00')->docs_skipped);
        $this->assertSame(0, $request->warnings()->where('code', 'ERP_DOCUMENT_CANCELLED')->where('status', 'open')->count());
    }

    public function test_f5_admin_gets_an_in_app_notification_once_per_new_revision(): void
    {
        $this->setUpErp();
        $admin = User::factory()->create(['is_active' => true]);
        $admin->roles()->attach(Role::where('code', Role::DIST_ADMIN)->firstOrFail());
        $manager = User::factory()->create(['is_active' => true]);
        $manager->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());

        $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-8', 1, '2026-12-15T05:00:00+00:00')));
        DistributionRequest::where('erp_doc_no', 'SO-8')->update(['last_human_edit_at' => now()]);

        $revise = fn (int $rev, string $at) => $this->sync($this->setOf(new MockErpAdapter('ERP-A'), $this->erpDoc('SO', 'SO-8', $rev, $at, ['remarks' => "Revisi {$rev}"])));
        $revise(2, '2026-12-15T05:10:00+00:00');
        $revise(2, '2026-12-15T05:11:00+00:00'); // same revision again: no second notice
        $this->assertSame(1, DB::table('notifications')->where('notifiable_id', $admin->id)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $manager->id)->count());

        $data = json_decode((string) DB::table('notifications')->value('data'), true);
        $this->assertSame('erp.revision_available', $data['event']);
        $this->assertSame(2, $data['revision']);
        $this->assertArrayNotHasKey('snapshot', $data);

        $revise(3, '2026-12-15T05:20:00+00:00');
        $this->assertSame(2, DB::table('notifications')->where('notifiable_id', $admin->id)->count());
    }
}
