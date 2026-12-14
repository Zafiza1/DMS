<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/**
 * Distribution validation and its separation of duties (T-056, API-SPEC 5.1, FR-007, SOD-01, SOD-02): whoever
 * entered, completed or submitted a request can neither validate, return nor reject it.
 */
class RequestValidationSodTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    private function body(string $decision): array
    {
        return match ($decision) {
            'validate' => ['decision' => 'validate', 'priority' => 'high', 'note' => 'ok'],
            'reject' => ['decision' => 'reject', 'note' => 'Bukan pekerjaan distribusi'],
            'revision' => ['decision' => 'revision', 'note' => 'Lengkapi alamat'],
        };
    }

    /** A user who is Admin Distribusi and Supervisor at once (SOD-15): rights are per record, not per role mix. */
    private function adminSupervisor(): User
    {
        return $this->userWithRoles([Role::DIST_ADMIN, Role::SUPERVISOR]);
    }

    public function test_enterer_cannot_validate(): void
    {
        $user = $this->adminSupervisor();
        $request = $this->submitted($user);

        foreach (['validate', 'revision', 'reject'] as $decision) {
            $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/validate", $this->body($decision))
                ->assertForbidden()
                ->assertJsonPath('error.code', 'SOD_OWN_ENTRY')
                ->assertJsonPath('error.message', 'Anda tidak dapat memvalidasi request yang Anda entry sendiri');
        }
        $this->assertSame('in_review', $request->fresh()->status->value);
        $this->assertFalse($user->can('validate', $request), 'the policy answers the same for can() checks');
    }

    public function test_completer_of_erp_draft_cannot_validate(): void
    {
        $erp = $this->erpDraft();
        $completer = $this->adminSupervisor();
        $complete = $this->payload();
        unset($complete['request_type_id']);
        $this->actingAs($completer)->patchJson("/api/v1/requests/{$erp->id}", ['expected_updated_at' => $erp->fresh()->updated_at->toIso8601String()] + $complete)->assertOk();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();

        foreach (['validate', 'revision', 'reject'] as $decision) {
            $this->actingAs($completer)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body($decision))
                ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_COMPLETION');
        }
        $this->assertSame('in_review', $erp->fresh()->status->value);
    }

    public function test_submitter_cannot_validate(): void
    {
        $erp = $this->erpDraft();
        $submitter = $this->adminSupervisor();
        $complete = $this->payload();
        unset($complete['request_type_id']);
        // Someone else completes the ERP draft; this user only presses submit.
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$erp->id}", ['expected_updated_at' => $erp->fresh()->updated_at->toIso8601String()] + $complete)->assertOk();
        $this->actingAs($submitter)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();

        $this->actingAs($submitter)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_COMPLETION')
            ->assertJsonPath('error.message', 'Anda tidak dapat memvalidasi request yang Anda lengkapi sendiri');
        // The one who completed it is a different Admin without validate rights: 403 FORBIDDEN, not a duty code.
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_other_validator_ok_on_system_request(): void
    {
        // An ERP row has no `entered_by` (NULL): the comparison must be NULL-safe and let any other validator act.
        $erp = $this->erpDraft(['status' => 'in_review', 'submitted_by' => $this->admin->id, 'completed_by' => $this->admin->id]);

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertOk()->assertJsonPath('data.status', 'validated');
        $this->assertNull($erp->fresh()->entered_by);
    }

    public function test_other_validator_ok_on_a_manual_request(): void
    {
        $request = $this->submitted($this->adminSupervisor());

        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('validate'))
            ->assertOk()->assertJsonPath('data.status', 'validated')->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.requestedPriority', 'normal');
    }

    public function test_validation_records_operational_priority_and_approval_trail(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('validate'))
            ->assertOk()
            ->assertJsonPath('data.status', 'validated')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.requestedPriority', 'normal')
            ->assertJsonPath('data.validatedBy', 'Supervisor');
        $this->assertDatabaseHas('request_approvals', ['distribution_request_id' => $request->id, 'action' => 'validate', 'approver_user_id' => $this->supervisor->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.validated', 'entity_id' => $request->id]);
    }

    public function test_only_validators_validate(): void
    {
        $request = $this->submitted();
        $helper = $this->userWithRoles([Role::HELPER]);

        foreach ([$this->admin, $this->otherAdmin, $this->superAdmin, $helper] as $user) {
            $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('validate'))->assertForbidden();
        }
        $this->assertSame('in_review', $request->fresh()->status->value);
    }

    public function test_validate_needs_priority_and_return_needs_note(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate'])
            ->assertStatus(422)->assertJsonValidationErrors(['priority']);
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'revision'])
            ->assertStatus(422)->assertJsonValidationErrors(['note']);
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => ['validate'], 'priority' => ['high']])
            ->assertStatus(422);
    }

    public function test_urgent_operational_priority_needs_a_reason_here_too(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'urgent'])
            ->assertStatus(422)->assertJsonPath('error.code', 'URGENT_REASON_REQUIRED');
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'urgent', 'urgent_reason' => 'pendek'])
            ->assertStatus(422)->assertJsonPath('error.code', 'URGENT_REASON_REQUIRED');
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'urgent', 'urgent_reason' => str_repeat('b', 501)])
            ->assertStatus(422)->assertJsonPath('error.code', 'URGENT_REASON_TOO_LONG');
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'urgent', 'urgent_reason' => 'Pelanggan menunggu di lokasi'])
            ->assertOk()->assertJsonPath('data.priority', 'urgent')->assertJsonPath('data.urgentReason', 'Pelanggan menunggu di lokasi');
    }

    public function test_the_admins_own_urgent_reason_carries_over_to_the_operational_priority(): void
    {
        $request = $this->submitted(null, ['priority' => 'urgent', 'urgent_reason' => 'Stok customer habis']);

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", ['decision' => 'validate', 'priority' => 'urgent'])
            ->assertOk()->assertJsonPath('data.urgentReason', 'Stok customer habis');
    }

    public function test_return_for_revision_goes_back_to_the_admin_who_edits_and_resubmits(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('revision'))
            ->assertOk()->assertJsonPath('data.status', 'revision')->assertJsonPath('data.decisionNote', 'Lengkapi alamat');
        $this->assertNull($request->fresh()->validated_at);

        $items = $this->payload()['items'];
        $items[0]['cargo_class'] = 'liquid_gas';
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$request->id}", ['expected_updated_at' => $request->fresh()->updated_at->toIso8601String(), 'items' => $items, 'priority' => 'high'])
            ->assertOk()->assertJsonPath('data.items.0.cargoClass', 'liquid_gas')->assertJsonPath('data.requestedPriority', 'high');
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$request->id}/submit")
            ->assertOk()->assertJsonPath('data.status', 'in_review')->assertJsonPath('data.decisionNote', null);
        $this->assertSame(1, DB::table('request_approvals')->where('distribution_request_id', $request->id)->where('action', 'revision')->count());
    }

    public function test_reject_ends_the_request(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('reject'))
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$request->id}/submit")
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_validate_only_while_in_review(): void
    {
        $draft = $this->createDraft();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$draft->id}/validate", $this->body('validate'))
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');

        $request = $this->submitted();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('validate'))->assertOk();
        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('revision'))
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_the_queue_shows_in_review_and_never_drafts(): void
    {
        $draft = $this->createDraft();
        $request = $this->submitted();

        $codes = array_column($this->actingAs($this->supervisor)->getJson('/api/v1/requests?status=in_review')->assertOk()->json('data'), 'code');
        $this->assertSame([$request->code], $codes);
        $this->assertNotContains($draft->code, $codes);
        $this->assertInstanceOf(DistributionRequest::class, $draft);
    }
}
