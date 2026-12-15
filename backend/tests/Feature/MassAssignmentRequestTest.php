<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** ST-91: trust columns never come from input, and wrongly typed JSON is a 422, never a 500 (T-056, T-042 follow-up). */
class MassAssignmentRequestTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    private function forged(User $stranger): array
    {
        return [
            'source' => 'erp', 'entered_by' => $stranger->id, 'submitted_by' => $stranger->id, 'completed_by' => $stranger->id,
            'requester_user_id' => $stranger->id, 'erp_system' => 'SAP', 'erp_doc_type' => 'SO', 'erp_doc_no' => 'SO-FORGED',
            'erp_doc_no_display' => 'x', 'erp_revision' => 9, 'erp_payload_hash' => str_repeat('a', 64), 'erp_snapshot' => ['x' => 1],
            'last_human_edit_at' => '2020-01-01 00:00:00', 'status' => 'validated', 'validated_by' => $stranger->id,
            'validated_at' => '2020-01-01 00:00:00', 'decided_by' => $stranger->id, 'decision_note' => 'forged', 'code' => 'DR-FORGED',
            'is_emergency' => true, 'emergency_reason' => 'forged emergency', 'submitted_at' => '2020-01-01 00:00:00',
        ];
    }

    private function assertClean(string $id): void
    {
        $row = DB::table('distribution_requests')->where('id', $id)->first();
        $this->assertSame('manual', $row->source);
        $this->assertSame('draft', $row->status);
        $this->assertSame($this->admin->id, $row->entered_by);
        $this->assertSame($this->admin->id, $row->requester_user_id);
        $this->assertNull($row->submitted_by);
        $this->assertNull($row->completed_by);
        $this->assertNull($row->submitted_at);
        $this->assertNull($row->validated_by);
        $this->assertNull($row->validated_at);
        $this->assertNull($row->decided_by);
        $this->assertNull($row->decision_note);
        foreach (['erp_system', 'erp_doc_type', 'erp_doc_no', 'erp_doc_no_display', 'erp_revision', 'erp_payload_hash', 'erp_snapshot', 'last_human_edit_at', 'emergency_reason'] as $column) {
            $this->assertNull($row->{$column}, $column);
        }
        $this->assertFalse((bool) $row->is_emergency);
        $this->assertNotSame('DR-FORGED', $row->code);
    }

    public function test_trust_columns_in_the_payload_are_ignored_on_create_and_update(): void
    {
        $stranger = User::factory()->create();
        $created = $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload($this->forged($stranger)))->assertCreated();
        $id = $created->json('data.id');
        $this->assertClean($id);

        $stamp = $created->json('data.updatedAt');
        $this->travel(2)->seconds();
        $this->actingAs($this->admin)->putJson("/api/v1/requests/{$id}", $this->forged($stranger) + ['description' => 'edited', 'expected_updated_at' => $stamp])->assertOk();
        $this->assertSame('edited', DB::table('distribution_requests')->where('id', $id)->value('description'));
        $this->assertClean($id);
    }

    public function test_trust_columns_in_the_payload_are_ignored_on_submit_and_validate(): void
    {
        $stranger = User::factory()->create();
        $draft = $this->createDraft();

        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit", $this->forged($stranger))->assertOk();
        $row = DB::table('distribution_requests')->where('id', $draft->id)->first();
        $this->assertSame($this->admin->id, $row->submitted_by);
        $this->assertSame('in_review', $row->status);
        $this->assertSame('manual', $row->source);

        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$draft->id}/validate", $this->forged($stranger) + ['decision' => 'validate', 'priority' => 'low'])->assertOk();
        $row = DB::table('distribution_requests')->where('id', $draft->id)->first();
        $this->assertSame($this->supervisor->id, $row->validated_by);
        $this->assertSame($this->admin->id, $row->entered_by);
        $this->assertSame('low', $row->priority);
    }

    public function test_an_erp_draft_keeps_its_identity_when_an_admin_edits_it(): void
    {
        $erp = $this->erpDraft();
        $complete = $this->payload();
        unset($complete['request_type_id']);

        $this->actingAs($this->admin)->patchJson("/api/v1/requests/{$erp->id}", $this->forged(User::factory()->create()) + $complete + ['expected_updated_at' => $erp->fresh()->updated_at->toIso8601String()])->assertOk();
        $row = DB::table('distribution_requests')->where('id', $erp->id)->first();
        $this->assertSame('erp', $row->source);
        $this->assertSame($erp->erp_doc_no, $row->erp_doc_no);
        $this->assertNull($row->entered_by);
        $this->assertSame($this->admin->id, $row->completed_by);
    }

    public function test_wrongly_typed_json_is_a_422_not_a_500(): void
    {
        $cases = [
            'priority' => ['normal'],
            'channel' => ['memo'],
            'requester_name' => ['a' => 'b'],
            'description' => ['x'],
            'urgent_reason' => ['alasan'],
            'needed_by' => ['2026-12-31'],
            'department_id' => [1],
            'request_type_id' => ['x'],
            'items' => 'bukan daftar',
            'locations' => 'bukan daftar',
        ];
        foreach ($cases as $field => $value) {
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload([$field => $value]))
                ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }

        $nested = [
            ['items' => [['description' => ['x'], 'qty' => 1, 'uom' => 'u']]],
            ['items' => [['description' => 'x', 'qty' => ['1']]]],
            ['items' => [['description' => 'x', 'qty' => 1, 'cargo_class' => ['general']]]],
            ['items' => [['description' => 'x', 'weight_kg' => 'berat']]],
            ['items' => ['bukan objek']],
            ['locations' => [['location_id' => ['x'], 'role' => 'pickup']]],
            ['locations' => [['location_id' => $this->pickup->id, 'role' => ['pickup']]]],
            ['locations' => ['bukan objek']],
        ];
        foreach ($nested as $override) {
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload($override))
                ->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }
    }

    public function test_numbers_have_sane_bounds(): void
    {
        foreach ([0, -1, 1000000000] as $qty) {
            $body = $this->payload(['items' => [['description' => 'x', 'qty' => $qty, 'uom' => 'u']]]);
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)->assertStatus(422)->assertJsonValidationErrors(['items.0.qty']);
        }
        foreach ([-1, 100000000] as $weight) {
            $body = $this->payload(['items' => [['description' => 'x', 'qty' => 1, 'uom' => 'u', 'weight_kg' => $weight]]]);
            $this->actingAs($this->admin)->postJson('/api/v1/requests', $body)->assertStatus(422)->assertJsonValidationErrors(['items.0.weight_kg']);
        }
        $this->actingAs($this->admin)->postJson('/api/v1/requests', $this->payload(['items' => [['description' => 'x', 'qty' => 1, 'uom' => 'u', 'weight_kg' => 0]]]))->assertCreated();
    }

    public function test_malformed_json_body_is_a_400_with_the_standard_envelope(): void
    {
        $this->actingAs($this->admin)->call('POST', '/api/v1/requests', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{"priority":')
            ->assertStatus(400)->assertJsonPath('error.code', 'BAD_REQUEST');
    }
}
