<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DistributionRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $requester;

    private User $approver;

    private User $otherDeptApprover;

    private User $manager;

    private string $typeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DmsSeeder::class);

        $this->requester = User::where('email', 'distadmin@dms.local')->firstOrFail();
        $this->approver = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->manager = User::where('email', 'manager@dms.local')->firstOrFail();
        $this->typeId = RequestType::where('code', 'DLV')->value('id');

        $otherDept = Department::where('code', 'PURCHASING')->firstOrFail();
        $this->otherDeptApprover = User::factory()->create([
            'department_id' => $otherDept->id,
            'password' => Hash::make('password'),
        ]);
        // Department scoping is gone (SP §5.1): a user without request:validate cannot decide, whatever the department.
        $this->otherDeptApprover->roles()->attach(Role::where('code', Role::DIST_ADMIN)->firstOrFail());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'request_type_id' => $this->typeId,
            'business_ref_type' => 'SO',
            'business_ref_no' => 'SO-001',
            'priority' => 'normal',
            'needed_by' => now()->addDay()->toDateTimeString(),
            'description' => 'Deliver 100 cylinders',
            'items' => [
                ['direction' => 'outbound', 'description' => 'Tabung LPG 3kg', 'qty' => 100, 'uom' => 'tabung'],
            ],
            'locations' => [
                ['seq' => 1, 'role' => 'pickup', 'location_name' => 'Gudang Utama'],
                ['seq' => 2, 'role' => 'delivery', 'location_name' => 'Customer A', 'contact_name' => 'Pak Hendra'],
            ],
        ], $overrides);
    }

    public function test_requester_can_create_request(): void
    {
        $response = $this->actingAs($this->requester)->postJson('/api/v1/requests', $this->payload());

        $response->assertCreated()->assertJsonPath('data.status', 'submitted');
        $this->assertDatabaseHas('distribution_requests', ['code' => 'DR-000001']);
        $this->assertDatabaseHas('request_items', ['description' => 'Tabung LPG 3kg']);
        $this->assertDatabaseHas('request_locations', ['location_name' => 'Customer A']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.created']);
    }

    public function test_create_requires_items_and_two_locations(): void
    {
        $response = $this->actingAs($this->requester)->postJson('/api/v1/requests', $this->payload([
            'items' => [],
            'locations' => [['seq' => 1, 'role' => 'pickup', 'location_name' => 'Only one']],
        ]));

        $response->assertUnprocessable()->assertJsonValidationErrors(['items', 'locations']);
    }

    public function test_dlv_requires_business_ref(): void
    {
        // DLV request type seeded with requires_business_ref = true.
        $payload = $this->payload(['business_ref_type' => null, 'business_ref_no' => null]);

        $this->actingAs($this->requester)->postJson('/api/v1/requests', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['business_ref_no']);
    }

    public function test_dept_approver_can_approve_own_department_request(): void
    {
        $dr = $this->createRequest();

        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve', 'note' => 'OK'])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_review'); // goes to Distribution validation (FR-007)

        $this->assertDatabaseHas('request_approvals', [
            'distribution_request_id' => $dr->id,
            'action' => 'approve',
        ]);
    }

    public function test_approver_from_other_department_cannot_decide(): void
    {
        $dr = $this->createRequest();

        $this->actingAs($this->otherDeptApprover)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])
            ->assertForbidden();
    }

    public function test_requester_cannot_approve_own_request(): void
    {
        // Give requester approver role in same dept to test self-approval block.
        $this->requester->roles()->attach(Role::where('code', Role::MANAGER)->firstOrFail());
        $dr = $this->createRequest();

        $this->actingAs($this->requester)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])
            ->assertForbidden();
    }

    public function test_reject_and_revision_flows(): void
    {
        $dr = $this->createRequest();

        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'revision', 'note' => 'Fix qty'])
            ->assertOk()
            ->assertJsonPath('data.status', 'revision');

        // Requester edits and resubmits
        $this->actingAs($this->requester)
            ->patchJson("/api/v1/requests/{$dr->id}", ['description' => 'Updated'])
            ->assertOk();

        $this->actingAs($this->requester)
            ->postJson("/api/v1/requests/{$dr->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'submitted');

        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'reject', 'note' => 'Not needed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');
    }

    public function test_cancel_is_terminal(): void
    {
        $dr = $this->createRequest(); // submitted

        $this->actingAs($this->requester)
            ->postJson("/api/v1/requests/{$dr->id}/cancel", ['note' => 'no longer needed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // Terminal state: further transitions are rejected.
        $this->actingAs($this->approver)
            ->postJson("/api/v1/requests/{$dr->id}/decide", ['action' => 'approve'])
            ->assertForbidden();
    }

    public function test_emergency_approve_requires_manager_and_flag(): void
    {
        $dr = DistributionRequest::create([
            'code' => 'DR-000777',
            'request_type_id' => $this->typeId,
            'requester_user_id' => $this->requester->id,
            'entered_by' => $this->requester->id, // 014 CHECK on PostgreSQL: a manual request names who keyed it in
            'department_id' => $this->requester->department_id,
            'priority' => 'urgent',
            'is_emergency' => true,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        // Planner cannot emergency approve
        $planner = User::where('email', 'supervisor@dms.local')->firstOrFail();
        $this->actingAs($planner)
            ->postJson("/api/v1/requests/{$dr->id}/emergency-approve")
            ->assertForbidden();

        $this->actingAs($this->manager)
            ->postJson("/api/v1/requests/{$dr->id}/emergency-approve", ['note' => ' urgent '])
            ->assertOk()
            ->assertJsonPath('data.status', 'validated');
    }

    public function test_request_view_holders_see_every_request_not_only_their_own(): void
    {
        $this->createRequest();
        $other = User::factory()->create([
            'department_id' => $this->requester->department_id,
            'password' => Hash::make('password'),
        ]);
        $other->roles()->attach(Role::where('code', Role::DIST_ADMIN)->firstOrFail());
        $this->actingAs($other)->postJson('/api/v1/requests', $this->payload());

        // No owner or department scoping any more (SP §5.1): every request:view holder reads every request.
        $response = $this->actingAs($this->requester)->getJson('/api/v1/requests');
        $response->assertOk();
        $this->assertCount(2, $response->json('data'));
    }

    public function test_api_is_served_under_v1_only(): void
    {
        $this->actingAs($this->requester)->getJson('/api/v1/requests')->assertOk();
        $this->actingAs($this->requester)->getJson('/api/requests')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    private function createRequest(): DistributionRequest
    {
        $response = $this->actingAs($this->requester)->postJson('/api/v1/requests', $this->payload());
        $response->assertCreated();

        return DistributionRequest::where('code', $response->json('data.code'))->firstOrFail();
    }

    public function test_trust_columns_in_the_payload_are_ignored_on_create_and_update(): void
    {
        $stranger = User::factory()->create();
        $forged = [
            'source' => 'erp', 'entered_by' => $stranger->id, 'submitted_by' => $stranger->id, 'completed_by' => $stranger->id,
            'requester_user_id' => $stranger->id, 'erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-FORGED',
            'erp_doc_no_display' => 'x', 'erp_revision' => 9, 'erp_payload_hash' => str_repeat('a', 64), 'erp_snapshot' => ['x' => 1],
            'last_human_edit_at' => '2020-01-01 00:00:00', 'urgent_reason' => 'forged reason text', 'channel' => 'memo',
        ];
        $assertClean = function (string $id) {
            $row = DB::table('distribution_requests')->where('id', $id)->first();
            $this->assertSame('manual', $row->source);
            $this->assertSame($this->requester->id, $row->entered_by);
            $this->assertSame($this->requester->id, $row->submitted_by);
            $this->assertSame($this->requester->id, $row->requester_user_id);
            $this->assertNull($row->completed_by);
            $this->assertNull($row->erp_system);
            $this->assertNull($row->erp_doc_no);
            $this->assertNull($row->erp_revision);
            $this->assertNull($row->erp_payload_hash);
            $this->assertNull($row->erp_snapshot);
            $this->assertNull($row->last_human_edit_at);
            $this->assertNull($row->urgent_reason);
            $this->assertNull($row->channel);
        };

        $created = $this->actingAs($this->requester)->postJson('/api/v1/requests', $this->payload($forged))->assertCreated();
        $id = $created->json('data.id');
        $assertClean($id);

        DB::table('distribution_requests')->where('id', $id)->update(['status' => 'revision']); // the only editable state
        $this->actingAs($this->requester)->putJson("/api/v1/requests/{$id}", $forged + ['description' => 'edited'])->assertSuccessful();
        $this->assertSame('edited', DB::table('distribution_requests')->where('id', $id)->value('description'));
        $assertClean($id);
    }
}
