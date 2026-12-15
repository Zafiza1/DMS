<?php

namespace Tests\Feature\Fleet;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleBlock;
use App\Domain\Fleet\Services\VehicleAvailability;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

/** T-064, SOD-09: only a Supervisor creates and clears downtime; clearing needs a note and tells the Manager. */
class DowntimeTest extends VehicleTestCase
{
    private function url(Vehicle $v, string $path = 'status'): string
    {
        return "/api/v1/vehicles/{$v->id}/{$path}";
    }

    public function test_create_supervisor_ok_and_audited(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'downtime', 'note' => 'Rem blong'])->assertOk()->assertJsonPath('data.status', 'downtime');

        $block = VehicleBlock::where('vehicle_id', $vehicle->id)->firstOrFail();
        $this->assertSame('downtime', $block->block_type->value);
        $this->assertSame('manual', $block->origin->value);
        $this->assertNull($block->ends_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.downtime_created', 'entity_id' => $vehicle->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vehicle.status_changed', 'entity_id' => $vehicle->id]);
    }

    /** @return array<string, array{string}> */
    public static function refusedRoles(): array
    {
        return ['super_admin' => ['superadmin'], 'manager' => ['manager'], 'dist_admin' => ['distadmin']];
    }

    #[DataProvider('refusedRoles')]
    public function test_create_refused(string $role): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as($role)->postJson($this->url($vehicle), ['status' => 'downtime', 'note' => 'Rem blong'])->assertForbidden();
        $this->assertSame(0, VehicleBlock::count());
    }

    public function test_create_twice_is_refused_while_active(): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'downtime'])->assertStatus(409)->assertJsonPath('error.code', 'DOWNTIME_ACTIVE');
    }

    public function test_end_before_start_is_refused_on_both_engines(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'maintenance', 'from' => '2026-12-20', 'to' => '2026-12-19'])
            ->assertUnprocessable()->assertJsonPath('error.details.0.field', 'to');
        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'maintenance', 'from' => '2026-12-20', 'to' => '2026-12-20'])->assertUnprocessable();
        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'maintenance', 'from' => '2026-12-20', 'to' => '2026-12-21'])->assertOk();
    }

    public function test_clear_supervisor_ok_audited_and_manager_notified(): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        $this->as('supervisor')->postJson($this->url($vehicle, 'downtime/clear'), ['note' => 'Rem sudah diperbaiki'])
            ->assertOk()->assertJsonPath('data.status', 'available');

        $block = VehicleBlock::where('vehicle_id', $vehicle->id)->firstOrFail();
        $this->assertNotNull($block->cleared_at);
        $this->assertSame('Rem sudah diperbaiki', $block->clear_note);
        $this->assertSame(User::where('email', 'supervisor@dms.local')->value('id'), $block->cleared_by);
        $log = AuditLog::where('action', 'vehicle.downtime_cleared')->firstOrFail();
        $this->assertSame('Rem sudah diperbaiki', $log->after['note']);
        $this->assertSame('vehicle.downtime_cleared', User::where('email', 'manager@dms.local')->firstOrFail()->notifications()->firstOrFail()->data['event']);
    }

    #[DataProvider('refusedRoles')]
    public function test_clear_refused(string $role): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        $this->as($role)->postJson($this->url($vehicle, 'downtime/clear'), ['note' => 'Rem sudah diperbaiki'])->assertForbidden();
        $this->assertNull(VehicleBlock::where('vehicle_id', $vehicle->id)->firstOrFail()->cleared_at);
    }

    public function test_note_required_at_least_10_characters(): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        foreach ([[], ['note' => ''], ['note' => 'short'], ['note' => '   123456789   '], ['note' => ['x']]] as $body) {
            $this->as('supervisor')->postJson($this->url($vehicle, 'downtime/clear'), $body)->assertStatus(422)->assertJsonPath('error.code', 'NOTE_REQUIRED');
        }
        $this->assertNull(VehicleBlock::where('vehicle_id', $vehicle->id)->firstOrFail()->cleared_at);
    }

    public function test_clear_without_downtime_is_conflict(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->as('supervisor')->postJson($this->url($vehicle, 'downtime/clear'), ['note' => 'Rem sudah diperbaiki'])
            ->assertStatus(409)->assertJsonPath('error.code', 'NOT_IN_DOWNTIME');
    }

    public function test_available_while_downtime_block_is_active_is_conflict(): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'available'])->assertStatus(409)->assertJsonPath('error.code', 'DOWNTIME_ACTIVE');
        $this->as('superadmin')->postJson($this->url($vehicle), ['status' => 'available'])->assertForbidden();
    }

    public function test_maintenance_on_top_of_active_downtime_is_refused(): void
    {
        $vehicle = Vehicle::factory()->downtime()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'maintenance'])->assertStatus(409)->assertJsonPath('error.code', 'DOWNTIME_ACTIVE');
        $this->assertSame('downtime', $vehicle->fresh()->status->value);
        $this->assertSame(1, VehicleBlock::where('vehicle_id', $vehicle->id)->active()->count());
    }

    public function test_available_clears_maintenance_blocks(): void
    {
        $vehicle = Vehicle::factory()->maintenance()->create();

        $this->as('supervisor')->postJson($this->url($vehicle), ['status' => 'available'])->assertOk();

        $this->assertSame(0, VehicleBlock::where('vehicle_id', $vehicle->id)->active()->count());
        $this->assertNotNull(VehicleBlock::where('vehicle_id', $vehicle->id)->firstOrFail()->clear_note);
    }

    public function test_eligibility_reads_the_block_set_not_the_status(): void
    {
        $service = app(VehicleAvailability::class);
        $statusOnly = Vehicle::factory()->create(['status' => 'maintenance']); // no block row: eligible
        $blocked = Vehicle::factory()->create();
        VehicleBlock::factory()->create(['vehicle_id' => $blocked->id, 'starts_at' => '2026-12-10 00:00:00', 'ends_at' => '2026-12-12 00:00:00']);

        $this->assertTrue($service->statusAllowsAssignment($statusOnly, '2026-12-10'));
        $this->assertFalse($service->statusAllowsAssignment($blocked, '2026-12-11'));
        $this->assertTrue($service->statusAllowsAssignment($blocked, '2026-12-12'), 'ends_at is exclusive');
        $this->assertTrue($service->statusAllowsAssignment($blocked, '2026-12-09'));
        $this->assertFalse($service->statusAllowsAssignment($blocked), 'undated: any uncleared block');
    }
}
