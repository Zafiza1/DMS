<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Services\SetupMode;
use App\Domain\Identity\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/** T-053: setup mode (SOD-08, SECURITY-PLAN 4.5). */
class SetupModeTest extends AdminTestCase
{
    private function close(?string $mg, ?string $sa): int
    {
        return Artisan::call('dms:close-setup-mode', array_filter(['--manager-signoff' => $mg, '--super-admin-signoff' => $sa]));
    }

    public function test_warning_only_before_close(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $mg = $this->userWith(Role::MANAGER);
        $res = $this->as($sa)->postJson("/api/v1/admin/users/{$mg->id}/roles", ['remove' => ['manager'], 'reason' => 'alasan ok'])->assertStatus(202);
        $this->assertSame('LAST_PRIVILEGED_ROLE', $res->json('warnings.0.code'));
        $this->assertTrue(SetupMode::isOpen());
    }

    public function test_close_refused_below_two_each(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $mg = $this->userWith(Role::MANAGER);
        $this->assertSame(1, $this->close($mg->email, $sa->email));
        $this->assertTrue(SetupMode::isOpen());
        $this->assertSame(0, AuditLog::where('action', 'system.setup_closed')->count());
    }

    public function test_close_refused_without_signoffs(): void
    {
        $this->withTwoOfEach();
        $this->assertSame(1, $this->close(null, null));
        $stranger = $this->userWith(Role::SUPERVISOR);
        $this->assertSame(1, $this->close($stranger->email, $stranger->email));
        $this->assertTrue(SetupMode::isOpen());
    }

    public function test_close_is_audited(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->assertSame(0, $this->close($mgs[0]->email, $sas[0]->email));
        $row = AuditLog::where('action', 'system.setup_closed')->firstOrFail();
        $this->assertSame(2, $row->after['superAdmins']);
        $this->assertSame(2, $row->after['managers']);
        $this->assertSame($mgs[0]->id, $row->after['managerSignoff']);
        $this->assertSame($sas[0]->id, $row->after['superAdminSignoff']);
        $this->assertTrue(SetupMode::isClosed());
        $this->assertSame(0, $this->close($mgs[0]->email, $sas[0]->email)); // idempotent
        $this->assertSame(1, AuditLog::where('action', 'system.setup_closed')->count());
    }

    public function test_no_api_route_reopens(): void
    {
        foreach (Route::getRoutes() as $route) {
            $this->assertStringNotContainsString('setup', $route->uri(), 'no route may touch setup mode');
        }
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->close($mgs[0]->email, $sas[0]->email);
        $this->as($sas[0])->postJson('/api/v1/admin/setup-mode', [])->assertNotFound();
        $this->assertTrue(SetupMode::isClosed());
    }

    public function test_enforced_after_close(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->close($mgs[0]->email, $sas[0]->email);
        $this->as($sas[0])->postJson("/api/v1/admin/users/{$mgs[1]->id}/roles", ['remove' => ['manager'], 'reason' => 'alasan ok'])
            ->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
        $this->assertSame(['manager'], $this->codes($mgs[1]));
    }
}
