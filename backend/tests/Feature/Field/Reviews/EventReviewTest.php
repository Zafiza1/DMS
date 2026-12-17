<?php

namespace Tests\Feature\Field\Reviews;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Identity\Auth\TokenIssuer;
use App\Domain\Identity\Models\Role;
use App\Models\User;
use Tests\Feature\Field\Assist\FieldAssistTestCase;

/** T-076 (PC-10, SP 4.6 c3, SOD-13): the driver confirms or disputes an assist upload at next login; the office decides. */
class EventReviewTest extends FieldAssistTestCase
{
    private User $manager;

    private string $cid;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->account(Role::MANAGER, 'mgr@example.test');
        $token = $this->assistToken();
        $event = $this->queued('checkin');
        $this->cid = $event['client_event_id'];
        $this->upload($token, [$event])->assertOk()->assertJsonPath('results.0.status', 'accepted');
    }

    private function reviewId(): string
    {
        return FieldEventReview::query()->firstOrFail()->id;
    }

    private function mine(?string $token = null): array
    {
        $token ??= $this->driverToken;

        return $this->api($token, 'GET', '/field/event-reviews?status=pending', $token === $this->helperToken ? self::OTHER_DEVICE : self::DEVICE)->assertOk()->json('reviews');
    }

    public function test_driver_sees_pending_reviews_at_next_login(): void
    {
        $list = $this->mine();

        $this->assertCount(1, $list);
        $this->assertSame($this->cid, $list[0]['clientEventId']);
        $this->assertSame('assist_upload', $list[0]['kind']);
        $this->assertSame('pending', $list[0]['status']);
        $this->assertSame($this->supervisor->id, $list[0]['uploadedByAssist']);
        $this->assertSame($this->supervisor->name, $list[0]['uploadedByAssistName']);
        $this->assertSame([], $this->mine($this->helperToken), 'only the person it was recorded for sees it');
    }

    public function test_confirm_is_idempotent_and_a_different_decision_is_409(): void
    {
        $id = $this->reviewId();

        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/confirm", self::DEVICE, [])->assertOk()->assertJsonPath('review.status', 'confirmed');
        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/confirm", self::DEVICE, [])->assertOk()->assertJsonPath('review.status', 'confirmed');
        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/dispute", self::DEVICE, ['reason' => 'Bukan saya yang mencatat ini'])
            ->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        $this->assertSame([], $this->mine());
        $this->assertNotNull(FieldAssistSession::query()->firstOrFail()->driver_confirmed_at);
        $event = FieldEvent::query()->firstOrFail();
        $this->assertSame('accepted', $event->status, 'the event row is never touched');
    }

    public function test_dispute_below_ten_characters_is_422(): void
    {
        $id = $this->reviewId();

        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/dispute", self::DEVICE, ['reason' => '  pendek  '])->assertStatus(422);
        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/dispute", self::DEVICE, [])->assertStatus(422);
        $this->assertNull(FieldEventReview::query()->firstOrFail()->driver_disputed_at);
    }

    public function test_dispute_notifies_supervisors_and_manager_and_is_audited(): void
    {
        $id = $this->reviewId();
        $reason = 'Saya tidak mencatat check-in ini';

        $this->api($this->driverToken, 'POST', "/field/event-reviews/{$id}/dispute", self::DEVICE, ['reason' => $reason])
            ->assertOk()->assertJsonPath('review.status', 'disputed')->assertJsonPath('review.disputeNote', $reason);

        $review = FieldEventReview::query()->firstOrFail();
        $this->assertNotNull($review->driver_disputed_at);
        $this->assertTrue($review->needs_review, 'a dispute keeps the event in the office queue');
        $this->assertNotNull(FieldAssistSession::query()->firstOrFail()->driver_disputed_at);
        $this->assertSame(1, $this->manager->notifications()->get()->filter(fn ($n) => ($n->data['event'] ?? null) === 'field.event_disputed')->count());
        $this->assertSame(1, $this->supervisor->notifications()->get()->filter(fn ($n) => ($n->data['event'] ?? null) === 'field.event_disputed')->count());
        $log = AuditLog::query()->where('action', 'field.event_disputed')->firstOrFail();
        $this->assertSame($this->driver->id, $log->actor_user_id);
    }

    public function test_another_users_review_is_404(): void
    {
        $id = $this->reviewId();

        $this->api($this->helperToken, 'POST', "/field/event-reviews/{$id}/confirm", self::OTHER_DEVICE, [])->assertNotFound();
        $this->api($this->helperToken, 'POST', "/field/event-reviews/{$id}/dispute", self::OTHER_DEVICE, ['reason' => 'Bukan milik saya sama sekali'])->assertNotFound();
    }

    public function test_office_decision_writes_the_review_row_only_and_is_one_way(): void
    {
        [, $web] = $this->webToken(Role::MANAGER, 'mgr.web@example.test');
        $uri = "/trips/{$this->trip->id}/events/{$this->cid}/review";

        $this->api($web, 'POST', $uri, null, ['decision' => 'confirm'])->assertOk()->assertJsonPath('review.outcome', 'confirmed');
        $this->api($web, 'POST', $uri, null, ['decision' => 'confirm'])->assertOk(); // idempotent
        $this->api($web, 'POST', $uri, null, ['decision' => 'dismiss', 'note' => 'salah catat'])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        $review = FieldEventReview::query()->firstOrFail();
        $this->assertSame('confirmed', $review->review_outcome);
        $this->assertFalse($review->needs_review);
        $this->assertNotNull($review->reviewed_by);
        $this->assertSame('accepted', FieldEvent::query()->firstOrFail()->status);
        $this->assertTrue(AuditLog::query()->where('action', 'field.event_reviewed')->exists());
    }

    public function test_dismiss_and_escalate_need_a_note(): void
    {
        [, $web] = $this->webToken(Role::MANAGER, 'mgr.web@example.test');
        $uri = "/trips/{$this->trip->id}/events/{$this->cid}/review";

        $this->api($web, 'POST', $uri, null, ['decision' => 'escalate'])->assertStatus(422)->assertJsonPath('error.code', 'NOTE_REQUIRED');
        $this->api($web, 'POST', $uri, null, ['decision' => 'escalate', 'note' => 'perlu ditinjau manajer'])->assertOk()->assertJsonPath('review.outcome', 'escalated');
        $this->api($web, 'POST', $uri, null, ['decision' => 'maybe'])->assertStatus(422);
    }

    /** APR-0018: a holder of `trip:events` may decide; one without it (Admin by default) may not. */
    public function test_review_decision_refused_for_the_plan_builder_the_uploader_and_a_user_without_trip_events(): void
    {
        $uri = "/trips/{$this->trip->id}/events/{$this->cid}/review";
        [$builder, $builderToken] = $this->webToken(Role::SUPERVISOR, 'builder.sv@example.test');
        $this->plan->forceFill(['created_by' => $builder->id])->save();
        [, $uploaderToken] = [null, TokenIssuer::issueWeb($this->supervisor)->plainTextToken];
        [, $adminToken] = $this->webToken(Role::DIST_ADMIN, 'admin.no-events@example.test');

        $this->api($builderToken, 'POST', $uri, null, ['decision' => 'confirm'])->assertForbidden()->assertJsonPath('error.code', 'SOD_ASSIST_OWN_PLAN');
        $this->api($uploaderToken, 'POST', $uri, null, ['decision' => 'confirm'])->assertForbidden();
        $this->api($adminToken, 'POST', $uri, null, ['decision' => 'confirm'])->assertForbidden();
        $this->assertNull(FieldEventReview::query()->firstOrFail()->review_outcome);
    }

    public function test_an_on_behalf_event_is_reviewed_through_the_same_route(): void
    {
        $res = $this->one($this->ev('checkin', [], ['on_behalf_of' => $this->externalCrew->id, 'client_at' => now()->toIso8601String()]));
        $this->assertSame('accepted', $res['status']);
        $event = FieldEvent::query()->where('client_event_id', $res['client_event_id'])->firstOrFail();
        [, $web] = $this->webToken(Role::MANAGER, 'mgr.web@example.test');

        $this->api($web, 'POST', "/trips/{$this->trip->id}/events/{$event->client_event_id}/review", null, ['decision' => 'confirm'])
            ->assertOk()->assertJsonPath('review.kind', 'on_behalf');
        $this->assertCount(1, $this->mine(), 'only the assist upload of setUp: on-behalf events never reach the driver list (the member has no login)');
    }
}
