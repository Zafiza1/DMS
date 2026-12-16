<?php

namespace Tests\Feature\Field\Assist;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Identity\Models\Role;
use Laravel\Sanctum\PersonalAccessToken;

/** T-076 (SP 4.6 conditions 1-7, SR-45, ST-45): the Supervisor-assisted shared-phone flow. */
class FieldAssistTest extends FieldAssistTestCase
{
    public function test_issue_gives_a_15_minute_device_scoped_token_and_a_session_row(): void
    {
        $res = $this->issueAssist()->assertCreated();
        $session = FieldAssistSession::query()->findOrFail($res->json('sessionId'));
        $this->assertSame($this->supervisor->id, $session->supervisor_user_id);
        $this->assertSame($this->driver->id, $session->driver_user_id);
        $this->assertSame(self::DEVICE, $session->device_id);
        $this->assertEquals(15 * 60, $session->issued_at->diffInSeconds($session->expires_at, true));
        $token = PersonalAccessToken::query()->where('tokenable_id', $this->supervisor->id)->firstOrFail();
        $this->assertSame(['field-assist'], $token->abilities);
        $this->assertSame(self::DEVICE, $token->device_id);
        $this->assertTrue($token->expires_at->equalTo($session->expires_at));
        $this->assertTrue(AuditLog::query()->where('action', 'field.assist_issued')->exists());
    }

    public function test_a_wrong_password_or_a_non_supervisor_cannot_issue(): void
    {
        $this->issueAssist(password: 'not-the-password-1')->assertUnauthorized();
        $this->issueAssist($this->account(Role::DIST_ADMIN, 'dist.admin@example.test'))->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
        $this->assertSame(0, FieldAssistSession::query()->count());
    }

    public function test_plan_builder_refused(): void
    {
        $this->plan->forceFill(['created_by' => $this->supervisor->id])->save();

        $this->issueAssist()->assertForbidden()->assertJsonPath('error.code', 'SOD_ASSIST_OWN_PLAN');
        $this->assertSame(0, FieldAssistSession::query()->count());
    }

    public function test_plan_builder_is_checked_again_at_upload(): void
    {
        $token = $this->assistToken();
        $this->plan->forceFill(['submitted_by' => $this->supervisor->id])->save(); // the queue is known only now

        $this->upload($token, [$this->queued()])->assertForbidden()->assertJsonPath('error.code', 'SOD_ASSIST_OWN_PLAN');
        $this->assertSame(0, FieldEvent::query()->count());
    }

    public function test_token_expires(): void
    {
        $token = $this->assistToken();
        $this->upload($token, [$this->queued()])->assertOk();

        $this->travel(16)->minutes();
        $this->upload($token, [$this->queued()])->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_EXPIRED');
    }

    public function test_other_device_refused(): void
    {
        $token = $this->assistToken();

        $this->assistCall($token, 'upload-queue', ['sentAt' => now()->toIso8601String(), 'events' => [$this->queued()]], self::OTHER_DEVICE)
            ->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_EXPIRED');
        // a phone the driver never used cannot be assisted at all
        $this->issueAssist(deviceId: self::OTHER_DEVICE)->assertNotFound();
        $this->assertSame(0, FieldEvent::query()->count());
    }

    public function test_other_endpoint_refused(): void
    {
        $token = $this->assistToken();

        foreach ([['GET', '/field/session'], ['POST', '/field/events/batch'], ['GET', '/field/trips'], ['GET', '/auth/me'], ['GET', '/schedule-board'], ['POST', '/field/uploads']] as [$method, $uri]) {
            $this->api($token, $method, $uri, self::DEVICE, [])->assertForbidden();
        }
        // and a normal field token or a web token is not an assist token
        $this->assistCall($this->driverToken, 'upload-queue', [])->assertForbidden();
        [, $web] = $this->webToken(Role::SUPERVISOR, 'web.sv@example.test');
        $this->assistCall($web, 'upload-queue', [], self::DEVICE)->assertForbidden();
    }

    public function test_limit_3_per_day(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->issueAssist()->assertCreated();
        }

        $this->issueAssist()->assertStatus(409)->assertJsonPath('error.code', 'ASSIST_LIMIT_REACHED');
        $this->assertSame(3, FieldAssistSession::query()->count());

        $this->travel(1)->days();
        $this->issueAssist()->assertCreated();
    }

    public function test_client_at_after_issue_refused(): void
    {
        $token = $this->assistToken();
        $after = $this->queued('checkin', [], ['client_at' => now()->addMinute()->toIso8601String()]);
        $before = $this->queued('checkin');

        $res = $this->upload($token, [$after, $before]);
        $res->assertOk();
        $this->assertSame('rejected', $res->json('results.0.status'));
        $res->assertJsonPath('results.0.code', 'CLIENT_AT_AFTER_ASSIST');
        $this->assertSame('blocked', $res->json('results.1.status'), 'later events of a refused trip wait (ordered replay)');
    }

    public function test_events_unchanged_review_row_created(): void
    {
        $token = $this->assistToken();
        $event = $this->queued('checkin');

        $res = $this->upload($token, [$event])->assertOk();
        $this->assertSame('accepted', $res->json('results.0.status'));
        $this->assertSame($this->supervisor->id, $res->json('results.0.uploadedByAssist'));

        $row = FieldEvent::query()->where('client_event_id', $event['client_event_id'])->firstOrFail();
        $this->assertSame($this->driver->id, $row->user_id, 'stored under the original user');
        $this->assertNotNull($row->assist_session_id);
        $review = FieldEventReview::query()->where('field_event_id', $row->id)->firstOrFail();
        $this->assertTrue($review->needs_review);
        $this->assertNull($review->driver_confirmed_at);

        // the same upload again is a duplicate: nothing new, still one review
        $again = $this->upload($token, [$event])->assertOk();
        $this->assertSame('duplicate', $again->json('results.0.status'));
        $this->assertSame(1, FieldEventReview::query()->count());

        // a record for somebody else is not this session's queue
        $this->upload($token, [$this->queued('checkin', [], ['user_id' => $this->helper->id])])->assertStatus(422);
    }

    public function test_discard_notices_ride_the_same_upload(): void
    {
        $token = $this->assistToken();
        $discard = [
            'client_event_id' => self::uuid(), 'type' => 'stop.arrive', 'trip_id' => $this->trip->id, 'client_at' => now()->subMinutes(10)->toIso8601String(),
            'reason' => 'SALAH_INPUT', 'summary' => 'Tiba di Toko A',
        ];

        $res = $this->upload($token, [], [$discard])->assertOk();
        $this->assertSame('recorded', $res->json('discards.0.status'));
        $row = FieldEventDiscard::query()->firstOrFail();
        $this->assertSame($this->driver->id, $row->user_id);
        $this->assertNotNull($row->assist_session_id);
    }

    public function test_wipe_requires_results(): void
    {
        $token = $this->assistToken();
        $event = $this->queued('checkin');
        $unknown = self::uuid();
        $wipe = fn (array $ids) => $this->assistCall($token, 'wipe-confirmation', [
            'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id, 'event_count' => count($ids), 'client_event_ids' => $ids,
        ]);

        $wipe([$event['client_event_id'], $unknown])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');
        $this->assertNull(FieldAssistSession::query()->firstOrFail()->ended_at, 'refused: the phone keeps its queue');

        $this->upload($token, [$event])->assertOk();
        $wipe([$event['client_event_id']])->assertOk()->assertJsonPath('ok', true);

        $session = FieldAssistSession::query()->firstOrFail();
        $this->assertNotNull($session->ended_at);
        $log = AuditLog::query()->where('action', 'field.queue_wiped_by_assist')->firstOrFail();
        $this->assertSame($this->supervisor->id, $log->actor_user_id);
        $this->assertSame(1, $log->after['count']);
        $this->assertSame($this->driver->id, $log->after['previousUserId']);
        $this->assertSame(0, PersonalAccessToken::query()->where('tokenable_id', $this->supervisor->id)->count(), 'the assist token ends with the wipe');
        $wipe([$event['client_event_id']])->assertUnauthorized();
    }

    public function test_wipe_count_must_match_and_notifies_manager_for_rejected_items(): void
    {
        $manager = $this->account(Role::MANAGER, 'mgr@example.test');
        $token = $this->assistToken();
        $rejected = $this->queued('stop.arrive', ['stop_id' => $this->depot->id]); // trip not started: stored as rejected
        $this->upload($token, [$rejected])->assertOk()->assertJsonPath('results.0.status', 'rejected');

        $this->assistCall($token, 'wipe-confirmation', [
            'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id, 'event_count' => 2, 'client_event_ids' => [$rejected['client_event_id']],
        ])->assertStatus(422);
        $this->assistCall($token, 'wipe-confirmation', [
            'device_id' => self::DEVICE, 'previous_user_id' => $this->driver->id, 'event_count' => 1, 'client_event_ids' => [$rejected['client_event_id']],
        ])->assertOk();

        $this->assertSame(1, $manager->notifications()->get()->filter(fn ($n) => ($n->data['event'] ?? null) === 'field.queue_wiped_with_exceptions')->count());
    }
}
