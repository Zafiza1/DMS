<?php

namespace Tests\Feature;

use App\Domain\Audit\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** Log of request steps read from the audit trail (owner request 2026-12-31). */
class RequestHistoryTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
    }

    public function test_every_step_is_listed_newest_first_with_who_did_it_and_why(): void
    {
        $draft = $this->createDraft();
        $this->travel(1)->minutes();
        $this->actingAs($this->admin)->postJson("/api/v1/requests/{$draft->id}/submit")->assertOk();
        $this->travel(1)->minutes();
        $this->actingAs($this->supervisor)->postJson("/api/v1/requests/{$draft->id}/validate", ['decision' => 'reject', 'note' => 'Alamat belum jelas'])->assertOk();
        $other = $this->createDraft();

        $rows = $this->actingAs($this->supervisor)->getJson("/api/v1/requests/history?request={$draft->id}")->assertOk()->json('data');
        $this->assertSame(['request.rejected', 'request.submitted', 'request.created'], array_column($rows, 'action'));
        $this->assertSame([$this->supervisor->name, 'in_review', 'rejected', 'Alamat belum jelas'], [$rows[0]['actor'], $rows[0]['fromStatus'], $rows[0]['toStatus'], $rows[0]['note']]);
        $this->assertSame($draft->code, $rows[0]['request']['code']);
        $this->assertNull($rows[1]['note']);
        $this->assertStringNotContainsString('user_agent', json_encode($rows));

        $all = $this->getJson('/api/v1/requests/history')->assertOk()->json('data');
        $this->assertCount(4, $all);
        $this->assertSame([$other->code], array_column(array_column($this->getJson("/api/v1/requests/history?q={$other->code}")->json('data'), 'request'), 'code'));
        $this->assertCount(1, $this->getJson('/api/v1/requests/history?action=request.rejected')->json('data'));
    }

    public function test_pages_and_other_audit_rows(): void
    {
        $draft = $this->createDraft();
        AuditLogger::record('user.updated', $this->admin, null, ['fields' => ['name']]);
        $this->createDraft();

        $first = $this->actingAs($this->supervisor)->getJson('/api/v1/requests/history?limit=1')->assertOk();
        $this->assertCount(1, $first->json('data'));
        $second = $this->getJson('/api/v1/requests/history?limit=1&cursor='.$first->json('meta.next_cursor'))->assertOk();
        $this->assertSame($draft->id, $second->json('data.0.request.id'));
        $this->assertNull($second->json('meta.next_cursor'), 'only request steps are listed');
        $this->getJson('/api/v1/requests/history?action=user.updated')->assertUnprocessable();
    }
}
