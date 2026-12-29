<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
                ->assertJsonPath('error.message', 'Anda tidak dapat memvalidasi permintaan yang Anda buat sendiri');
        }
        $this->assertSame('in_review', $request->fresh()->status->value);
        $this->assertFalse($user->can('validate', $request), 'the policy answers the same for can() checks');
    }

    public function test_the_detail_tells_a_blocked_validator_why_and_others_get_null(): void
    {
        $user = $this->adminSupervisor();
        $request = $this->submitted($user);
        $url = "/api/v1/requests/{$request->id}";

        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('data.viewerSodBlock', 'SOD_OWN_ENTRY');

        $other = $this->userWithRoles([Role::SUPERVISOR]);
        $this->actingAs($other)->getJson($url)->assertOk()->assertJsonPath('data.viewerSodBlock', null);

        $this->actingAs($other)->postJson("{$url}/validate", $this->body('validate'))->assertOk();
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('data.viewerSodBlock', null);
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
            ->assertJsonPath('error.message', 'Anda tidak dapat memvalidasi permintaan yang Anda lengkapi sendiri');
        // The one who completed it is a different Admin without validate rights: 403 FORBIDDEN, not a duty code.
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
    }

    private function completionBody(): array
    {
        $body = $this->payload();
        unset($body['request_type_id']);

        return $body;
    }

    private function patchErp($erp, User $as, array $body)
    {
        return $this->actingAs($as)->patchJson("/api/v1/requests/{$erp->id}", ['expected_updated_at' => $erp->fresh()->updated_at->toIso8601String()] + $body);
    }

    /** T-056 QA F1: `completed_by` and `submitted_by` keep only the last actor; the audit trail keeps everyone. */
    public function test_an_earlier_completer_stays_refused_after_another_admin_edits_and_submits(): void
    {
        $erp = $this->erpDraft();
        $first = $this->adminSupervisor();
        $this->patchErp($erp, $first, ['description' => 'dilengkapi pertama'])->assertOk();
        $this->patchErp($erp, $this->otherAdmin, $this->completionBody())->assertOk();
        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();

        $row = DB::table('distribution_requests')->where('id', $erp->id)->first();
        $this->assertSame($this->otherAdmin->id, $row->completed_by, 'the columns alone would have let the first completer through');
        foreach (['validate', 'revision', 'reject'] as $decision) {
            $this->actingAs($first)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body($decision))
                ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_COMPLETION');
        }
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))->assertOk();
    }

    public function test_a_submitter_stays_refused_after_a_return_for_revision_and_a_resubmit_by_someone_else(): void
    {
        $erp = $this->erpDraft();
        $first = $this->adminSupervisor();
        $this->patchErp($erp, $first, $this->completionBody())->assertOk();
        $this->actingAs($first)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('revision'))->assertOk();
        $this->patchErp($erp, $this->otherAdmin, ['description' => 'diperbaiki'])->assertOk();
        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();

        $this->assertSame($this->otherAdmin->id, DB::table('distribution_requests')->where('id', $erp->id)->value('submitted_by'));
        $this->actingAs($first)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_COMPLETION');
    }

    public function test_the_enterer_stays_refused_with_the_entry_code_across_revision_cycles(): void
    {
        $user = $this->adminSupervisor();
        $request = $this->submitted($user);
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('revision'))->assertOk();
        $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/submit")->assertOk();

        $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ENTRY');
    }

    public function test_an_evidence_uploader_of_an_erp_draft_cannot_validate_it(): void
    {
        Storage::fake('local');
        $erp = $this->erpDraft(['channel' => 'memo']);
        $uploader = $this->adminSupervisor();
        $this->actingAs($uploader)->post("/api/v1/requests/{$erp->id}/attachments", ['file' => UploadedFile::fake()->createWithContent('memo.pdf', "%PDF-1.4\n%%EOF\n")], ['Accept' => 'application/json'])->assertCreated();
        $this->patchErp($erp, $this->otherAdmin, $this->completionBody())->assertOk();
        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk();

        $this->actingAs($uploader)->postJson("/api/v1/requests/{$erp->id}/validate", $this->body('validate'))
            ->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_COMPLETION');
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

    public function test_a_rejected_request_goes_back_to_review_when_resubmitted(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$request->id}/validate", $this->body('reject'))
            ->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$request->id}/submit")
            ->assertOk()->assertJsonPath('data.status', 'in_review');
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
