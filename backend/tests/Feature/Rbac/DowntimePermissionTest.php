<?php

namespace Tests\Feature\Rbac;

use App\Domain\Fleet\Models\Vehicle;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** T-049 security review F1: downtime is a Supervisor-only decision (SOD-09/10), not plain `fleet:manage`. */
class DowntimePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);
    }

    private function as(string $email): self
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(User::where('email', $email)->firstOrFail());
    }

    /** @return array<string, array{0: string}> */
    public static function deniedUsers(): array
    {
        return ['super_admin' => ['superadmin@dms.local'], 'manager' => ['manager@dms.local'], 'dist_admin' => ['distadmin@dms.local'], 'driver' => ['driver@dms.local']];
    }

    #[DataProvider('deniedUsers')]
    public function test_only_supervisor_creates_downtime(string $email): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as($email)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'downtime', 'note' => 'Ban pecah'])->assertForbidden();
        $this->assertNotSame('downtime', $vehicle->fresh()->status->value);
    }

    #[DataProvider('deniedUsers')]
    public function test_only_supervisor_clears_downtime(string $email): void
    {
        $vehicle = Vehicle::factory()->create(['status' => 'downtime']);

        $this->as($email)->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available'])->assertForbidden();
        $this->assertSame('downtime', $vehicle->fresh()->status->value);
    }

    public function test_supervisor_creates_and_clears_downtime(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor@dms.local')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'downtime', 'note' => 'Ban pecah'])
            ->assertOk()->assertJsonPath('data.status', 'downtime');
        $this->as('supervisor@dms.local')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available', 'note' => 'Ban diganti'])
            ->assertStatus(409)->assertJsonPath('error.code', 'DOWNTIME_ACTIVE');
        $this->as('supervisor@dms.local')->postJson("/api/v1/vehicles/{$vehicle->id}/downtime/clear", ['note' => 'Ban sudah diganti'])
            ->assertOk()->assertJsonPath('data.status', 'available');
    }

    public function test_super_admin_still_sets_the_other_statuses(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('superadmin@dms.local')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'maintenance'])->assertOk();
        $this->as('superadmin@dms.local')->postJson("/api/v1/vehicles/{$vehicle->id}/status", ['status' => 'available'])->assertOk();
    }
}
