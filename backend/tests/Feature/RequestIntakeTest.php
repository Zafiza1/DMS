<?php

namespace Tests\Feature;

use App\Domain\Identity\Models\Role;
use App\Domain\Locations\Models\Location;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Services\RequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** Request intake by Admin Distribusi (T-056, API-SPEC 5.1, CR-0001): entry, submit, edit, cancel, warnings. */
class RequestIntakeTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    private function stamp(DistributionRequest $request): string
    {
        return $request->fresh()->updated_at->toIso8601String();
    }

    public function test_admin_creates_a_manual_draft_with_server_side_provenance(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload())->assertCreated();

        $response->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.source', 'manual')
            ->assertJsonPath('data.enteredBy.id', $this->admin->id)
            ->assertJsonPath('data.requesterName', 'Bu Sari')
            ->assertJsonPath('data.channel', 'whatsapp');
        $row = DB::table('distribution_requests')->where('id', $response->json('data.id'))->first();
        $this->assertSame($this->admin->id, $row->entered_by);
        $this->assertNull($row->submitted_by);
        $this->assertNull($row->submitted_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.created', 'entity_id' => $row->id]);
    }

    public function test_only_admin_distribusi_enters_requests(): void
    {
        foreach ([$this->supervisor, $this->manager, $this->superAdmin] as $user) {
            $this->actingAs($user)->postJson('/api/v1/requests', $this->payload())->assertForbidden();
        }
    }

    public function test_admin_submit_goes_to_in_review(): void
    {
        $draft = $this->createDraft();

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_review');

        $row = DB::table('distribution_requests')->where('id', $draft->id)->first();
        $this->assertSame($this->admin->id, $row->entered_by);
        $this->assertSame($this->admin->id, $row->submitted_by);
        $this->assertNotNull($row->submitted_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.submitted', 'entity_id' => $draft->id]);
    }

    public function test_no_department_approval_step(): void
    {
        $request = $this->submitted();

        $this->assertSame(0, DB::table('request_approvals')->where('distribution_request_id', $request->id)->count());
        $this->assertNull($request->decided_by);
        $this->assertArrayNotHasKey('submitted', RequestService::transitions());
        foreach (RequestService::transitions() as $targets) {
            $this->assertNotContains('submitted', $targets);
        }
        foreach ([$this->manager, $this->supervisor, $this->admin, $this->superAdmin] as $user) {
            $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/decide", ['action' => 'approve'])
                ->assertStatus(410)->assertJsonPath('error.code', 'ENDPOINT_RETIRED');
            $this->actingAs($user)->postJson("/api/v1/requests/{$request->id}/emergency-approve")
                ->assertStatus(410)->assertJsonPath('error.code', 'ENDPOINT_RETIRED');
        }
        $this->assertSame('in_review', $request->fresh()->status->value);
    }

    public function test_urgent_needs_reason(): void
    {
        foreach ([null, '', '         ', 'pendek', '   123456789   '] as $reason) {
            $body = $this->payload(['priority' => 'urgent'] + ($reason === null ? [] : ['urgent_reason' => $reason]));
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'URGENT_REASON_REQUIRED')
                ->assertJsonPath('error.details.0.field', 'urgent_reason')
                ->assertJsonPath('error.details.0.issue', 'URGENT_REASON_REQUIRED');
        }
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload(['priority' => 'urgent', 'urgent_reason' => str_repeat('a', 501)]))
            ->assertStatus(422)->assertJsonPath('error.code', 'URGENT_REASON_TOO_LONG');

        $ok = $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload(['priority' => 'urgent', 'urgent_reason' => '  Stok customer habis  ']))
            ->assertCreated()->assertJsonPath('data.urgentReason', 'Stok customer habis');
        $this->assertSame('Stok customer habis', DB::table('distribution_requests')->where('id', $ok->json('data.id'))->value('urgent_reason'));

        // 500 characters is the inclusive limit.
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload(['priority' => 'urgent', 'urgent_reason' => str_repeat('a', 500)]))->assertCreated();
        // A reason without the urgent priority is dropped, never stored.
        $plain = $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload(['urgent_reason' => 'tidak relevan sama sekali']))->assertCreated();
        $this->assertNull($plain->json('data.urgentReason'));
    }

    public function test_changing_priority_to_urgent_on_edit_needs_a_reason_and_leaving_urgent_clears_it(): void
    {
        $draft = $this->createDraft();

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft), 'priority' => 'urgent'])
            ->assertStatus(422)->assertJsonPath('error.code', 'URGENT_REASON_REQUIRED');
        $this->travel(2)->seconds();
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft), 'priority' => 'urgent', 'urgent_reason' => 'Pelanggan menunggu di lokasi'])
            ->assertOk()->assertJsonPath('data.urgentReason', 'Pelanggan menunggu di lokasi')->assertJsonPath('data.requestedPriority', 'urgent');
        $this->travel(2)->seconds();
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft), 'priority' => 'normal'])
            ->assertOk()->assertJsonPath('data.urgentReason', null);
    }

    public function test_volume_ignored(): void
    {
        $body = $this->payload();
        $body['items'][0]['volume_m3'] = 12.5;
        $body['volume_m3'] = 99;
        $response = $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)->assertCreated();

        $this->assertNull(DB::table('request_items')->where('distribution_request_id', $response->json('data.id'))->value('volume_m3'));
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$response->json('data.id')}/submit")->assertOk();
    }

    public function test_weight_required_for_planning(): void
    {
        $body = $this->payload();
        unset($body['items'][0]['weight_kg']);
        $created = $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertCreated()
            ->assertJsonPath('data.warnings.0.code', 'WEIGHT_MISSING_ENTRY')
            ->assertJsonPath('data.warnings.0.severity', 'warning');
        $id = $created->json('data.id');
        $this->assertNull(DB::table('request_items')->where('distribution_request_id', $id)->value('weight_kg'), 'never coerced to 0');

        // A missing weight is a warning at entry and at submit (API-SPEC 5.1); the plan engine blocks it (WEIGHT_UNKNOWN, T-068 renames it).
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$id}/submit")
            ->assertOk()->assertJsonPath('data.status', 'in_review')->assertJsonPath('data.warnings.0.code', 'WEIGHT_MISSING_ENTRY');
        $this->actingAs($this->supervisor)->getJson("/api/v1/requests/{$id}/warnings")
            ->assertOk()
            ->assertJsonPath('data.0.code', 'WEIGHT_MISSING_ENTRY')
            ->assertJsonPath('data.0.message', 'Berat belum diisi, wajib sebelum perencanaan')
            ->assertJsonPath('data.0.data.lines.0', 1);
    }

    public function test_weight_warning_resolves_when_every_line_has_a_weight(): void
    {
        $body = $this->payload();
        unset($body['items'][0]['weight_kg']);
        $draft = $this->createDraft(null, $body);
        $this->assertSame(1, $draft->warnings()->where('status', 'open')->count());

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft), 'items' => $this->payload()['items']])
            ->assertOk()->assertJsonPath('data.warnings', []);
        $this->assertSame(0, $draft->warnings()->where('status', 'open')->count());
        $this->assertSame(1, $draft->warnings()->where('status', 'resolved')->count());
        $this->actingAs($this->admin)->getJson("/api/v1/requests/{$draft->id}/warnings")->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_a_warning_can_be_marked_as_read_and_stays_so_until_it_changes(): void
    {
        $body = $this->payload();
        unset($body['items'][0]['weight_kg']);
        $draft = $this->createDraft(null, $body);
        $url = "/api/v1/requests/{$draft->id}/warnings/WEIGHT_MISSING_ENTRY/dismiss";

        $this->actingAs($this->superAdmin)->postJson($url)->assertForbidden();
        $this->actingAs($this->supervisor)->postJson($url)->assertOk()
            ->assertJsonPath('data.code', 'WEIGHT_MISSING_ENTRY')->assertJsonPath('data.status', 'acknowledged')->assertJsonPath('data.acknowledgedBy', $this->supervisor->id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'request.warning_dismissed', 'actor_user_id' => $this->supervisor->id]);

        $this->actingAs($this->admin)->postJson($url)->assertOk()->assertJsonPath('data.acknowledgedBy', $this->supervisor->id);
        $this->postJson("/api/v1/requests/{$draft->id}/warnings/ERP_ANOMALY/dismiss")->assertNotFound();

        // Saved again with the same gap: still read. A new gap opens it again; a filled one closes it.
        $save = fn (array $items) => $this->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft->fresh()), 'items' => $items])->assertOk();
        $statuses = fn (): array => $draft->warnings()->where('code', 'WEIGHT_MISSING_ENTRY')->orderBy('status')->pluck('status')->all();
        $save($body['items']);
        $this->assertSame(['acknowledged'], $statuses());
        $save([$body['items'][0], $body['items'][0]]);
        $this->assertSame(['open'], $statuses());
        $save($this->payload()['items']);
        $this->assertSame(['resolved'], $statuses());
    }

    public function test_stops_from_location_master(): void
    {
        $body = $this->payload();
        $body['locations'][0]['location_name'] = 'Nama Karangan Klien';
        $body['locations'][0]['address'] = 'Alamat karangan';
        $body['locations'][0]['seq'] = 9;
        $response = $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)->assertCreated();

        $response->assertJsonPath('data.locations.0.locationName', 'Gudang Utama')
            ->assertJsonPath('data.locations.0.address', 'Jl. Industri 1')
            ->assertJsonPath('data.locations.0.seq', 1)
            ->assertJsonPath('data.locations.1.timeWindowStart', '08:00');
        $stop = DB::table('request_locations')->where('distribution_request_id', $response->json('data.id'))->orderBy('seq')->first();
        $this->assertSame($this->pickup->id, $stop->location_id);
        $this->assertEquals(-6.2, (float) $stop->lat);
    }

    public function test_stop_refuses_inactive_and_unknown_locations(): void
    {
        $inactive = Location::factory()->inactive()->create();
        $body = $this->payload();
        $body['locations'][1]['location_id'] = $inactive->id;
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.details.0.field', 'locations.1.location_id')
            ->assertJsonPath('error.details.0.issue', 'LOCATION_INACTIVE')
            ->assertJsonPath('error.details.0.message', "Lokasi {$inactive->code} tidak aktif");

        $body['locations'][1]['location_id'] = '11111111-1111-4111-8111-111111111111';
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertStatus(422)->assertJsonPath('error.details.0.issue', 'LOCATION_NOT_FOUND');

        $body['locations'][1] = ['role' => 'delivery', 'name' => 'Teks bebas', 'address' => 'Jl. Bebas'];
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertStatus(422)->assertJsonPath('error.details.0.field', 'locations.1.location_id');
    }

    public function test_stop_windows_must_end_after_they_start_and_cargo_class_is_validated(): void
    {
        $body = $this->payload();
        $body['locations'][1]['time_window_start'] = '16:00';
        $body['locations'][1]['time_window_end'] = '08:00';
        $body['items'][0]['cargo_class'] = 'explosive';
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertStatus(422)->assertJsonValidationErrors(['items.0.cargo_class', 'locations.1.time_window_end']);

        unset($body['items'][0]['cargo_class']);
        $body['locations'][1]['time_window_start'] = '08:00';
        $body['locations'][1]['time_window_end'] = '16:00';
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertCreated()->assertJsonPath('data.items.0.cargoClass', 'general');
    }

    public function test_validation_messages_are_indonesian(): void
    {
        $body = $this->payload();
        unset($body['requester_name']);
        $body['channel'] = 'pigeon';
        $response = $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)->assertStatus(422);

        $messages = collect($response->json('error.details'))->pluck('message', 'field');
        $this->assertSame('Nama pemohon wajib diisi.', $messages['requester_name']);
        $this->assertSame('Saluran permintaan tidak valid.', $messages['channel']);
    }

    public function test_channel_and_evidence_are_optional_at_submit(): void
    {
        foreach ([null, 'memo', 'email', 'phone'] as $channel) {
            $draft = $this->createDraft(null, ['channel' => $channel]);
            $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk();
        }
    }

    public function test_a_delivery_needs_only_the_place_to_deliver_to(): void
    {
        $draft = $this->createDraft(null, ['locations' => [['location_id' => $this->delivery->id, 'role' => 'delivery']]]);

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk();
    }

    public function test_submit_of_an_incomplete_request_lists_the_missing_fields(): void
    {
        $draft = $this->createDraft(null, ['items' => [['description' => 'Tanpa jumlah']], 'locations' => [['location_id' => $this->pickup->id, 'role' => 'pickup']]]);

        $response = $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")
            ->assertStatus(422)->assertJsonPath('error.code', 'REQUEST_INCOMPLETE');
        $fields = array_column($response->json('error.details'), 'field');
        $this->assertEqualsCanonicalizing(['items.0.qty', 'items.0.uom', 'locations'], $fields);
        $this->assertSame('Data permintaan belum lengkap: jumlah barang 1 (Tanpa jumlah), satuan barang 1 (Tanpa jumlah), titik antar', $response->json('error.message'));
    }

    public function test_erp_draft_is_completed_by_any_admin_and_submitted_when_complete(): void
    {
        $erp = $this->erpDraft();

        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$erp->id}/submit")
            ->assertStatus(422)->assertJsonPath('error.code', 'REQUEST_INCOMPLETE');

        $complete = $this->payload();
        unset($complete['request_type_id']);
        $this->actingAs($this->otherAdmin)->patchJson("/api/v1/requests/{$erp->id}", ['expected_updated_at' => $this->stamp($erp)] + $complete)->assertOk();
        $row = DB::table('distribution_requests')->where('id', $erp->id)->first();
        $this->assertSame($this->otherAdmin->id, $row->completed_by);
        $this->assertNotNull($row->last_human_edit_at);
        $this->assertSame('erp', $row->source);
        $this->assertNull($row->entered_by, 'an ERP row never gets a human author');

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$erp->id}/submit")->assertOk()->assertJsonPath('data.status', 'in_review');
        $this->assertSame($this->admin->id, DB::table('distribution_requests')->where('id', $erp->id)->value('submitted_by'));
    }

    public function test_the_erp_completion_warning_follows_what_is_still_missing(): void
    {
        $erp = $this->erpDraft();
        $warning = $erp->warnings()->create(['code' => 'ERP_NEEDS_COMPLETION', 'severity' => 'warning', 'status' => 'open', 'raised_at' => now(),
            'data' => ['fields' => ['requester_name', 'items', 'locations']]]);
        $edit = fn (array $data) => $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$erp->id}", ['expected_updated_at' => $this->stamp($erp->fresh())] + $data)->assertOk();
        $complete = $this->payload();

        $edit(['department_id' => $complete['department_id'], 'requester_name' => 'Contoh', 'items' => $complete['items']]);
        $this->assertSame(['open', ['locations']], [$warning->fresh()->status, $warning->fresh()->data['fields']]);

        $edit(['locations' => $complete['locations']]);
        $this->assertSame('resolved', $warning->fresh()->status);
        $this->assertNotNull($warning->fresh()->resolved_at);
    }

    public function test_only_the_enterer_edits_a_manual_request(): void
    {
        $draft = $this->createDraft();
        $stamp = $this->stamp($draft);

        $this->actingAs($this->otherAdmin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'x'])->assertForbidden();
        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertForbidden();
        foreach ([$this->supervisor, $this->manager, $this->superAdmin] as $user) {
            $this->actingAs($user)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'x'])->assertForbidden();
        }
    }

    public function test_edit_needs_a_fresh_expected_updated_at(): void
    {
        $draft = $this->createDraft();
        $stamp = $this->stamp($draft);

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['description' => 'tanpa stempel'])
            ->assertStatus(422)->assertJsonValidationErrors(['expected_updated_at']);
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => ['x']])->assertStatus(422);

        $this->travel(5)->seconds();
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'versi A'])
            ->assertOk()->assertJsonPath('data.description', 'versi A');
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'versi B'])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
        $this->assertSame('versi A', $draft->fresh()->description);
    }

    public function test_two_edits_in_the_same_second_with_one_token_cannot_both_win(): void
    {
        $this->freezeTime();
        $draft = $this->createDraft();
        $stamp = $this->stamp($draft);

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'versi A'])
            ->assertOk();
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $stamp, 'description' => 'versi B'])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
        $this->assertSame('versi A', $draft->fresh()->description);

        // The fresh token still works, again inside the same frozen second.
        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$draft->id}", ['expected_updated_at' => $this->stamp($draft), 'description' => 'versi C'])
            ->assertOk();
        $this->assertSame('versi C', $draft->fresh()->description);
    }

    public function test_edit_and_submit_outside_draft_or_revision_answer_state_invalid(): void
    {
        $request = $this->submitted();

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$request->id}", ['expected_updated_at' => $this->stamp($request), 'description' => 'x'])
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID')
            ->assertJsonPath('error.message', 'Status permintaan tidak mengizinkan aksi ini (ditinjau)');
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$request->id}/submit")
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_cancel_rules(): void
    {
        $draft = $this->createDraft();

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/cancel", [])->assertStatus(422)->assertJsonValidationErrors(['note']);
        $this->actingAs($this->otherAdmin)->postJson("/api/v1/requests/{$draft->id}/cancel", ['note' => 'bukan milik saya'])->assertForbidden();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/cancel", ['note' => 'Salah entri'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.decisionNote', 'Salah entri');

        $inReview = $this->submitted();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$inReview->id}/cancel", ['note' => 'ingin batal'])->assertForbidden();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$inReview->id}/cancel", ['note' => 'Dibatalkan pelanggan'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$inReview->id}/cancel", ['note' => 'dua kali'])
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');

        $planned = DistributionRequest::factory()->create(['status' => 'planned']);
        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$planned->id}/cancel", ['note' => 'batalkan rencana dulu'])
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_warnings_endpoint_is_gated_by_permission_and_lists_open_and_acknowledged(): void
    {
        $draft = $this->createDraft();
        $draft->warnings()->create(['code' => 'ERP_REVISION_AVAILABLE', 'severity' => 'warning', 'status' => 'open', 'raised_at' => now()]);
        $draft->warnings()->create(['code' => 'ERP_SYNC_FAILED', 'severity' => 'info', 'status' => 'resolved', 'raised_at' => now(), 'resolved_at' => now()]);

        foreach ([$this->admin, $this->supervisor, $this->manager, $this->superAdmin] as $user) {
            $this->actingAs($user)->getJson("/api/v1/requests/{$draft->id}/warnings")
                ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'ERP_REVISION_AVAILABLE');
        }
        $helper = $this->userWithRoles([Role::HELPER]);
        $this->actingAs($helper)->getJson("/api/v1/requests/{$draft->id}/warnings")->assertForbidden();
    }

    public function test_request_view_holders_see_every_request_not_only_their_own(): void
    {
        $this->createDraft($this->admin);
        $this->createDraft($this->otherAdmin);

        $this->actingAs($this->otherAdmin)->getJson('/api/v1/requests')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_type_that_requires_a_business_reference_refuses_a_request_without_one(): void
    {
        // DLV is seeded with requires_business_ref = true.
        $body = $this->payload(['business_ref_type' => null, 'business_ref_no' => null]);

        $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)
            ->assertStatus(422)->assertJsonValidationErrors(['business_ref_no']);
    }

    public function test_cancelled_is_terminal(): void
    {
        $draft = $this->createDraft();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/cancel", ['note' => 'Salah entri'])->assertOk();

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
        $this->actingAs($this->manager)->postJson("/api/v1/requests/{$draft->id}/cancel", ['note' => 'lagi'])
            ->assertStatus(409)->assertJsonPath('error.code', 'REQUEST_STATE_INVALID');
    }

    public function test_api_is_served_under_v1_only(): void
    {
        $this->actingAs($this->admin)->getJson('/api/v1/requests')->assertOk();
        $this->actingAs($this->admin)->getJson('/api/requests')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }
}
