<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Permission;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestType;
use App\Domain\Requests\Services\RequestService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** `request:needs-approval`, resubmitting a rejected request, and the cargo direction that follows from the type. */
class RequestApprovalPermissionTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    private function override(User $user, string $code, string $effect): User
    {
        $user->permissionOverrides()->attach(Permission::where('code', $code)->value('id'), ['effect' => $effect]);

        return $user->fresh();
    }

    public function test_a_submitter_without_the_permission_skips_the_review(): void
    {
        $draft = $this->createDraft(overrides: ['cargo_weight_kg' => 100, 'cargo_volume_m3' => 1, 'cargo_area_m2' => 1]);
        $admin = $this->override($this->admin, 'request:needs-approval', 'revoke');

        $this->actingAs($admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk()
            ->assertJsonPath('data.status', 'validated');

        $this->assertDatabaseHas('request_approvals', ['distribution_request_id' => $draft->id, 'approver_user_id' => $admin->id, 'action' => 'validate']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.validated', 'entity_id' => $draft->id]);
        $this->assertSame($admin->id, $draft->fresh()->submitted_by);
    }

    public function test_skipping_the_review_still_needs_the_cargo_dimensions(): void
    {
        $draft = $this->createDraft(overrides: ['cargo_weight_kg' => null, 'cargo_volume_m3' => null, 'cargo_area_m2' => null]);
        $admin = $this->override($this->admin, 'request:needs-approval', 'revoke');

        $this->actingAs($admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertUnprocessable()
            ->assertJsonPath('error.code', 'CARGO_DIMENSIONS_REQUIRED');
        $this->assertSame('draft', $draft->fresh()->status->value);
    }

    public function test_super_admin_never_needs_approval_and_others_do_unless_it_is_cleared(): void
    {
        $granted = $this->override($this->superAdmin, 'request:needs-approval', 'grant');
        $this->assertFalse($granted->needsRequestApproval());
        $this->assertNotContains('request:needs-approval', $granted->permissionCodes());
        User::query()->where('is_primary_super_admin', true)->update(['is_primary_super_admin' => false]);
        $this->superAdmin->forceFill(['is_primary_super_admin' => true])->save();
        $this->assertNotContains('request:needs-approval', $this->superAdmin->fresh()->permissionCodes());

        $this->assertTrue($this->admin->fresh()->needsRequestApproval());
        $this->assertFalse($this->override($this->admin, 'request:needs-approval', 'revoke')->needsRequestApproval());
    }

    public function test_only_a_user_exempt_from_approval_may_decide_their_own_request_in_review(): void
    {
        $request = $this->submitted();
        $request->forceFill(['entered_by' => $this->supervisor->id])->save();
        $service = app(RequestService::class);

        $this->assertSame('SOD_OWN_ENTRY', $service->separationOfDutiesBlock($request, $this->supervisor));
        $exempt = $this->override($this->supervisor, 'request:needs-approval', 'revoke');
        $this->assertNull($service->separationOfDutiesBlock($request, $exempt));

        $request->forceFill(['entered_by' => $this->superAdmin->id])->save();
        $this->assertNull($service->separationOfDutiesBlock($request, $this->superAdmin));
    }

    public function test_everybody_else_needs_approval_until_the_code_is_seeded(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('SQLite only: dms_app may not write the role tables, so the missing seed cannot be staged on PostgreSQL.');
        }
        $permission = Permission::where('code', 'request:needs-approval')->firstOrFail();
        DB::table('role_permission')->where('permission_id', $permission->id)->delete();
        $this->assertFalse($this->admin->fresh()->needsRequestApproval());

        $permission->delete();
        $this->assertTrue($this->admin->fresh()->needsRequestApproval());
    }

    public function test_a_rejected_request_is_corrected_resubmitted_and_reviewed_again(): void
    {
        $request = $this->submitted();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'reject', 'note' => 'Alamat salah'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');

        $stamp = $this->actingAs($this->admin)->getJson("/api/v1/requests/{$request->id}")->json('data.updatedAt');
        $this->patchJson("/api/v1/requests/{$request->id}", ['requester_name' => 'Bu Rina', 'expected_updated_at' => $stamp])->assertOk();
        $this->postJson("/api/v1/requests/{$request->id}/submit")->assertOk()
            ->assertJsonPath('data.status', 'in_review')->assertJsonPath('data.decisionNote', null);

        $this->assertDatabaseHas('request_approvals', ['distribution_request_id' => $request->id, 'action' => 'reject', 'note' => 'Alamat salah']);
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'normal'])->assertForbidden();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", [
            'decision' => 'validate', 'priority' => 'normal', 'cargo_weight_kg' => 100, 'cargo_volume_m3' => 1, 'cargo_area_m2' => 1,
        ])->assertOk()->assertJsonPath('data.status', 'validated');
    }

    public function test_the_request_type_sets_the_cargo_direction(): void
    {
        foreach (['DLV' => 'outbound', 'PUP' => 'inbound'] as $code => $direction) {
            $type = RequestType::firstOrCreate(['code' => $code], ['name' => $code, 'requires_business_ref' => false]);
            $payload = $this->payload(['request_type_id' => $type->id, 'business_ref_no' => 'SO-1']);
            $payload['items'] = array_map(fn (array $item) => array_diff_key($item, ['direction' => 1]), $payload['items']);
            $id = $this->actingAs($this->admin)->postJson('/api/v1/requests', $payload)->assertCreated()->json('data.id');
            $this->assertSame([$direction], DistributionRequest::find($id)->items->pluck('direction')->unique()->values()->all());
        }
    }
}
