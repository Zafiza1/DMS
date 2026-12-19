<?php

namespace Tests\Feature\Erp;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ErpSyncFixtures;
use Tests\TestCase;

/** T-086 SR-40 (SECURITY-PLAN §8.1 `erp.sync_triggered`): a manual "Sync now" leaves an audit row with the actor. */
class ErpSyncAuditTest extends TestCase
{
    use ErpSyncFixtures, RefreshDatabase;

    public function test_sync_now_is_audited_with_the_actor_and_run(): void
    {
        $this->setUpErp();
        Queue::fake();
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());
        $this->withToken(TokenIssuer::issueWeb($user, 'test')->plainTextToken);

        $runId = $this->postJson('/api/v1/integrations/erp/sync')->assertStatus(202)->json('data.runId');

        $row = AuditLog::query()->where('action', 'erp.sync_triggered')->sole();
        $this->assertSame($user->id, $row->actor_user_id);
        $this->assertSame($runId, $row->entity_id);
        $this->assertSame((new ErpSyncRun)->getMorphClass(), $row->entity_type);
        $this->assertSame('manual', $row->after['trigger']);
    }

    public function test_a_refused_sync_writes_no_audit_row(): void
    {
        $this->setUpErp();
        Queue::fake();
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::where('code', Role::SUPERVISOR)->firstOrFail());
        $this->withToken(TokenIssuer::issueWeb($user, 'test')->plainTextToken);

        $this->postJson('/api/v1/integrations/erp/sync')->assertForbidden();
        $this->assertSame(0, AuditLog::query()->where('action', 'erp.sync_triggered')->count());
    }
}
