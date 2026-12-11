<?php

namespace Tests\Feature;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * APR-0004: Distribution validation step (FR-007), requester emergency flag,
 * admin separation of duties, cargo class and location time windows.
 */
class DistributionValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $approver;

    private User $planner;

    private User $manager;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);

        $this->requester = User::where('email', 'distadmin@dms.local')->firstOrFail();
        $this->approver = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->admin = User::where('email', 'superadmin@dms.local')->firstOrFail();

        // Multi-role users (SOD-15): the checks below are per record, so these users also hold dist_admin and enter requests themselves.
        $entry = Role::where('code', Role::DIST_ADMIN)->firstOrFail();
        foreach ([$this->planner, $this->manager, $this->admin] as $user) {
            $user->roles()->attach($entry);
            $user->unsetRelation('roles');
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'request_type_id' => RequestType::where('code', 'DLV')->value('id'),
            'business_ref_type' => 'SO',
            'business_ref_no' => 'SO-001',
            'priority' => 'normal',
            'items' => [
                ['direction' => 'outbound', 'description' => 'Tabung LPG 3kg', 'qty' => 100, 'uom' => 'tabung', 'cargo_class' => 'pressurized_gas'],
            ],
            'locations' => [
                ['seq' => 1, 'role' => 'pickup', 'location_name' => 'Gudang Utama'],
                ['seq' => 2, 'role' => 'delivery', 'location_name' => 'Customer A', 'time_window_start' => '08:00', 'time_window_end' => '16:00'],
            ],
        ], $overrides);
    }

    private function createRequest(?User $as = null, array $overrides = []): DistributionRequest
    {
        $response = $this->actingAs($as ?? $this->requester)->postJson('/api/v1/requests', $this->payload($overrides));
        $response->assertCreated();

        return DistributionRequest::where('code', $response->json('data.code'))->firstOrFail();
    }

    private function approvedRequest(): DistributionRequest
    {
        $dr = $this->createRequest();
        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_review');

        return $dr;
    }

    public function test_planner_validates_and_sets_operational_priority(): void
    {
        $dr = $this->approvedRequest();

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high', 'note' => 'Slot pagi'])
            ->assertOk()
            ->assertJsonPath('data.status', 'validated')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.requestedPriority', 'normal')
            ->assertJsonPath('data.validatedBy', 'Supervisor');

        $this->assertDatabaseHas('distribution_requests', ['id' => $dr->id, 'validated_by' => $this->planner->id]);
        $this->assertDatabaseHas('request_approvals', ['distribution_request_id' => $dr->id, 'action' => 'approve', 'approver_user_id' => $this->approver->id]);
        $this->assertDatabaseHas('request_approvals', ['distribution_request_id' => $dr->id, 'action' => 'validate', 'approver_user_id' => $this->planner->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.validated', 'entity_id' => $dr->id]);
    }

    public function test_validation_requires_dept_approval_first(): void
    {
        $dr = $this->createRequest(); // still submitted

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high'])
            ->assertForbidden();
    }

    public function test_only_distribution_roles_can_validate(): void
    {
        $dr = $this->approvedRequest();

        foreach ([$this->requester, User::where('email', 'driver@dms.local')->firstOrFail()] as $user) {
            $this->actingAs($user)
                ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high'])
                ->assertForbidden();
        }
    }

    public function test_dept_approver_cannot_decide_again_once_in_review(): void
    {
        $dr = $this->approvedRequest();

        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'reject', 'note' => 'changed mind'])
            ->assertForbidden();
    }

    public function test_validate_needs_priority_and_return_needs_note(): void
    {
        $dr = $this->approvedRequest();

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority']);

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['note']);

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision', 'note' => 'Alamat kurang lengkap'])
            ->assertOk()
            ->assertJsonPath('data.status', 'revision')
            ->assertJsonPath('data.decisionNote', 'Alamat kurang lengkap');
    }

    public function test_requester_revision_updates_requested_priority(): void
    {
        $dr = $this->approvedRequest();
        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision', 'note' => 'Cek deadline']);

        $this->actingAs($this->requester)
            ->patchJson("/api/v1/requests/{$dr->id}", ['priority' => 'urgent'])
            ->assertOk()
            ->assertJsonPath('data.requestedPriority', 'urgent');
    }

    public function test_admin_cannot_approve_or_validate_own_request(): void
    {
        $dr = $this->createRequest($this->admin);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])
            ->assertForbidden();

        $dr->update(['status' => 'in_review']);

        $this->actingAs($this->admin)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high'])
            ->assertForbidden();
    }

    public function test_requester_may_flag_emergency_only_with_reason(): void
    {
        $this->actingAs($this->requester)
            ->postJson('/api/v1/requests', $this->payload(['is_emergency' => true]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['emergency_reason']);

        $dr = $this->createRequest(null, ['is_emergency' => true, 'emergency_reason' => 'Stok customer habis', 'priority' => 'urgent']);

        $this->assertTrue($dr->is_emergency);
        $this->assertSame('Stok customer habis', $dr->emergency_reason);
    }

    public function test_only_manager_can_emergency_approve(): void
    {
        $dr = $this->createRequest(null, ['is_emergency' => true, 'emergency_reason' => 'Stok customer habis']);

        foreach ([$this->admin, $this->planner, $this->requester] as $user) {
            $this->actingAs($user)
                ->postJson("/api/v1/requests/{$dr->id}/emergency-approve")
                ->assertForbidden();
        }

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/emergency-approve", ['note' => 'Jalur cepat'])
            ->assertOk()
            ->assertJsonPath('data.status', 'validated');

        $this->assertDatabaseHas('distribution_requests', ['id' => $dr->id, 'validated_by' => $this->manager->id]);
    }

    public function test_cargo_class_and_time_window_are_stored(): void
    {
        $response = $this->actingAs($this->requester)->postJson('/api/v1/requests', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('data.items.0.cargoClass', 'pressurized_gas')
            ->assertJsonPath('data.locations.1.timeWindowStart', '08:00')
            ->assertJsonPath('data.locations.1.timeWindowEnd', '16:00');
    }

    public function test_cargo_class_defaults_to_general(): void
    {
        $payload = $this->payload();
        unset($payload['items'][0]['cargo_class']);

        $this->actingAs($this->requester)->postJson('/api/v1/requests', $payload)
            ->assertCreated()
            ->assertJsonPath('data.items.0.cargoClass', 'general');
    }

    public function test_invalid_cargo_class_and_reversed_time_window_rejected(): void
    {
        $payload = $this->payload();
        $payload['items'][0]['cargo_class'] = 'explosive';
        $payload['locations'][1]['time_window_start'] = '16:00';
        $payload['locations'][1]['time_window_end'] = '08:00';

        $this->actingAs($this->requester)->postJson('/api/v1/requests', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.cargo_class', 'locations.1.time_window_end']);
    }

    public function test_fr007_scenario_queue_trail_and_priorities(): void
    {
        $dr = $this->approvedRequest();

        $queue = $this->actingAs($this->planner)->getJson('/api/v1/requests?status=in_review')->assertOk();
        $this->assertSame([$dr->code], array_column($queue->json('data'), 'code'));

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high'])
            ->assertOk()
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.requestedPriority', 'normal')
            ->assertJsonCount(2, 'data.approvals');

        $this->actingAs($this->planner)->getJson('/api/v1/requests?status=in_review')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_distribution_reject_ends_the_request(): void
    {
        $dr = $this->approvedRequest();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'reject', 'note' => 'Bukan pekerjaan distribusi'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_validate_only_allowed_while_in_review(): void
    {
        $dr = $this->approvedRequest();
        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'low'])
            ->assertOk();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision', 'note' => 'again'])
            ->assertForbidden();
    }

    public function test_planner_cannot_validate_own_request(): void
    {
        $dr = $this->createRequest($this->planner);
        $dr->update(['status' => 'in_review']);

        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'high'])
            ->assertForbidden();
    }

    public function test_revision_clears_previous_validation_and_resubmit_restarts_flow(): void
    {
        $dr = $this->approvedRequest();
        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision', 'note' => 'Lengkapi alamat']);

        $this->assertNull($dr->fresh()->validated_at);

        $payload = $this->payload();
        $payload['items'][0]['cargo_class'] = 'liquid_gas';
        $payload['locations'][1]['time_window_start'] = '09:00';
        $payload['locations'][1]['time_window_end'] = '11:30';

        $this->actingAs($this->requester)
            ->patchJson("/api/v1/requests/{$dr->id}", ['items' => $payload['items'], 'locations' => $payload['locations']])
            ->assertOk()
            ->assertJsonPath('data.items.0.cargoClass', 'liquid_gas')
            ->assertJsonPath('data.locations.1.timeWindowStart', '09:00')
            ->assertJsonPath('data.locations.1.timeWindowEnd', '11:30');

        $this->actingAs($this->requester)
            ->postJson("/api/v1/requests/{$dr->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');
    }

    public function test_patch_rejects_reversed_time_window(): void
    {
        $dr = $this->approvedRequest();
        $this->actingAs($this->planner)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'revision', 'note' => 'x']);

        $payload = $this->payload();
        $payload['locations'][1]['time_window_start'] = '15:00';
        $payload['locations'][1]['time_window_end'] = '07:00';

        $this->actingAs($this->requester)
            ->patchJson("/api/v1/requests/{$dr->id}", ['locations' => $payload['locations']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['locations.1.time_window_end']);
    }

    public function test_manager_can_emergency_approve_from_in_review_and_audit_marks_it(): void
    {
        $dr = $this->createRequest(null, ['is_emergency' => true, 'emergency_reason' => 'Stok customer habis']);
        $this->actingAs($this->approver)->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])->assertOk();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/emergency-approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'validated');

        $this->assertDatabaseHas('audit_logs', ['action' => 'request.emergency_approved', 'entity_id' => $dr->id]);
    }

    public function test_manager_cannot_emergency_approve_own_request(): void
    {
        $dr = $this->createRequest($this->manager, ['is_emergency' => true, 'emergency_reason' => 'Mendesak']);

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/emergency-approve")
            ->assertForbidden();
    }

    public function test_creation_audit_records_emergency_flag_and_reason(): void
    {
        $dr = $this->createRequest(null, ['is_emergency' => true, 'emergency_reason' => 'Stok customer habis']);

        $log = AuditLog::where('action', 'request.created')->where('entity_id', $dr->id)->firstOrFail();
        $this->assertTrue((bool) data_get($log->after, 'is_emergency'));
        $this->assertSame('Stok customer habis', data_get($log->after, 'emergency_reason'));
    }

    public function test_cancel_from_in_review(): void
    {
        $dr = $this->approvedRequest();

        $this->actingAs($this->requester)
            ->postJson("/api/v1/requests/{$dr->id}/cancel", ['note' => 'Tidak jadi'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_warehouse_cannot_validate(): void
    {
        $dr = $this->approvedRequest();
        $warehouse = User::factory()->create(['department_id' => $this->planner->department_id]);
        $warehouse->roles()->attach(Role::where('code', Role::HELPER)->firstOrFail());

        $this->actingAs($warehouse)
            ->postJson("/api/v1/requests/{$dr->id}/validate", ['decision' => 'validate', 'priority' => 'low'])
            ->assertForbidden();
    }
}
