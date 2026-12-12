<?php

namespace Tests\Feature;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/** T-044: migration 018b, field app tables (DATABASE-SCHEMA section 8), constraints and relations. */
class FieldTablesSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES = ['field_events', 'field_uploads', 'field_event_discards', 'field_devices', 'trip_assignment_history', 'field_event_reviews', 'field_assist_sessions'];

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_180000_018b_create_field_tables.php');
    }

    private function assertRejected(callable $fn, string $message): void
    {
        // Savepoint: after an expected SQL error PostgreSQL aborts the surrounding test transaction (the suite also runs there).
        try {
            DB::transaction($fn);
            $this->fail($message);
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_all_seven_tables_exist(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_event_round_trips_json_casts_and_relations(): void
    {
        $event = FieldEvent::factory()->create(['payload' => ['qty' => 3], 'on_behalf' => false]);
        $event->refresh();

        $this->assertSame(['qty' => 3], $event->payload);
        $this->assertFalse($event->on_behalf);
        $this->assertFalse($event->late_after_token_expiry);
        $this->assertNotNull($event->created_at);
        $this->assertNull($event->updated_at);
        $this->assertTrue($event->trip->is(Trip::find($event->trip_id)));
        $this->assertTrue($event->user->is(User::find($event->user_id)));
        $this->assertSame(64, strlen($event->payload_hash));
    }

    public function test_event_idempotency_is_per_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $trip = Trip::factory()->create();
        $cid = (string) Str::uuid();

        FieldEvent::factory()->create(['user_id' => $a->id, 'trip_id' => $trip->id, 'client_event_id' => $cid]);
        FieldEvent::factory()->create(['user_id' => $b->id, 'trip_id' => $trip->id, 'client_event_id' => $cid]);

        $this->expectException(UniqueConstraintViolationException::class);
        FieldEvent::factory()->create(['user_id' => $a->id, 'trip_id' => $trip->id, 'client_event_id' => $cid]);
    }

    public function test_event_type_and_status_checks(): void
    {
        $this->assertRejected(fn () => FieldEvent::factory()->create(['type' => 'trip.cancel']), 'unknown type');
        $this->assertRejected(fn () => FieldEvent::factory()->create(['status' => 'duplicate']), 'duplicate is a response, never stored');
        foreach (FieldEvent::TYPES as $type) {
            $this->assertSame($type, FieldEvent::factory()->create(['type' => $type])->type);
        }
    }

    public function test_non_accepted_event_needs_a_code(): void
    {
        $this->assertRejected(fn () => FieldEvent::factory()->create(['status' => 'rejected']), 'rejected without code');
        $this->assertRejected(fn () => FieldEvent::factory()->create(['status' => 'blocked']), 'blocked without code');
        $this->assertSame('rejected', FieldEvent::factory()->rejected()->create()->status);
        $this->assertSame('blocked', FieldEvent::factory()->blocked()->create()->status);
    }

    public function test_on_behalf_flag_must_match_on_behalf_of(): void
    {
        $crew = CrewMember::factory()->helper()->create();

        $this->assertRejected(fn () => FieldEvent::factory()->create(['on_behalf' => true]), 'flag without crew member');
        $this->assertRejected(fn () => FieldEvent::factory()->create(['on_behalf' => false, 'on_behalf_of' => $crew->id]), 'crew member without flag');

        $ok = FieldEvent::factory()->create(['on_behalf' => true, 'on_behalf_of' => $crew->id]);
        $this->assertTrue($ok->onBehalfOf->is($crew));
    }

    public function test_resend_links_to_the_rejected_original(): void
    {
        $original = FieldEvent::factory()->rejected()->create();
        $resend = FieldEvent::factory()->create([
            'user_id' => $original->user_id, 'trip_id' => $original->trip_id, 'resend_of_event_id' => $original->id,
        ]);

        $this->assertTrue($resend->resendOf->is($original));
    }

    public function test_event_fks_are_restrict(): void
    {
        $event = FieldEvent::factory()->create();

        $this->assertRejected(fn () => DB::table('trips')->where('id', $event->trip_id)->delete(), 'trip with events');
        $this->assertRejected(fn () => DB::table('users')->where('id', $event->user_id)->delete(), 'user with events');

        $resend = FieldEvent::factory()->create(['resend_of_event_id' => $event->id]);
        $this->assertRejected(fn () => DB::table('field_events')->where('id', $event->id)->delete(), 'original with a resend');
        $this->assertNotNull($resend->id);
    }

    public function test_event_token_and_device_have_no_foreign_key(): void
    {
        $event = FieldEvent::factory()->create(['token_id' => 987654321, 'device_id' => (string) Str::uuid()]);

        $this->assertSame(987654321, $event->fresh()->token_id);
    }

    public function test_upload_checks(): void
    {
        $this->assertRejected(fn () => FieldUpload::factory()->create(['kind' => 'video']), 'kind');
        $this->assertRejected(fn () => FieldUpload::factory()->create(['mime' => 'image/gif']), 'mime');
        $this->assertRejected(fn () => FieldUpload::factory()->create(['size_bytes' => 0]), 'size');
        foreach (FieldUpload::MIMES as $mime) {
            $this->assertSame($mime, FieldUpload::factory()->create(['mime' => $mime])->mime);
        }
    }

    public function test_upload_idempotency_is_per_user(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $cid = (string) Str::uuid();

        FieldUpload::factory()->create(['user_id' => $a->id, 'client_upload_id' => $cid]);
        FieldUpload::factory()->create(['user_id' => $b->id, 'client_upload_id' => $cid]);

        $this->expectException(UniqueConstraintViolationException::class);
        FieldUpload::factory()->create(['user_id' => $a->id, 'client_upload_id' => $cid]);
    }

    public function test_one_signature_per_stop_but_many_photos(): void
    {
        $first = FieldUpload::factory()->signature()->create();

        FieldUpload::factory()->count(6)->create(['trip_id' => $first->trip_id, 'stop_id' => $first->stop_id]);
        $this->assertSame(7, FieldUpload::where('stop_id', $first->stop_id)->count());

        $this->assertRejected(
            fn () => FieldUpload::factory()->signature()->create(['trip_id' => $first->trip_id, 'stop_id' => $first->stop_id]),
            'second signature on the same stop'
        );
    }

    public function test_upload_attaches_to_an_event_after_insert(): void
    {
        $upload = FieldUpload::factory()->create();
        $event = FieldEvent::factory()->create(['trip_id' => $upload->trip_id, 'stop_id' => $upload->stop_id, 'type' => 'evidence.attach']);

        $this->assertNull($upload->attachedEvent);
        DB::table('field_uploads')->where('id', $upload->id)->update(['attached_event_id' => $event->id]);

        $this->assertTrue($upload->fresh()->attachedEvent->is($event));
        $this->assertTrue($upload->stop->is($upload->stop));
    }

    public function test_discard_checks_and_idempotency(): void
    {
        $this->assertRejected(fn () => FieldEventDiscard::factory()->create(['reason_code' => 'BORED']), 'reason code');
        foreach (FieldEventDiscard::REASONS as $reason) {
            $this->assertSame($reason, FieldEventDiscard::factory()->create(['reason_code' => $reason])->reason_code);
        }

        $first = FieldEventDiscard::factory()->create();
        $this->assertRejected(
            fn () => FieldEventDiscard::factory()->create(['user_id' => $first->user_id, 'client_event_id' => $first->client_event_id]),
            'same discard twice'
        );
        // Another user may reuse the id: idempotency is per user.
        $this->assertNotNull(FieldEventDiscard::factory()->create(['client_event_id' => $first->client_event_id])->id);
    }

    public function test_discard_has_no_foreign_key_to_events(): void
    {
        $this->assertNotNull(FieldEventDiscard::factory()->create(['client_event_id' => (string) Str::uuid()])->id);
        $this->assertFalse(collect(Schema::getForeignKeys('field_event_discards'))->contains(fn ($fk) => $fk['foreign_table'] === 'field_events'));
    }

    public function test_review_is_one_per_event_with_paired_checks(): void
    {
        $event = FieldEvent::factory()->blocked()->create();
        $review = FieldEventReview::factory()->create(['field_event_id' => $event->id]);

        $this->assertTrue($review->needs_review);
        $this->assertTrue($review->event->is($event));
        $this->assertTrue($event->review->is($review));
        $this->assertRejected(fn () => FieldEventReview::factory()->create(['field_event_id' => $event->id]), 'second review for one event');

        $reviewer = User::factory()->create();
        $other = FieldEventReview::factory()->create();
        $this->assertRejected(fn () => $other->forceFill(['reviewed_by' => $reviewer->id])->save(), 'reviewer without time');
        $this->assertRejected(fn () => $other->forceFill(['reviewed_by' => null, 'reviewed_at' => now()])->save(), 'time without reviewer');
        $this->assertRejected(fn () => $other->forceFill(['review_outcome' => 'maybe'])->save(), 'outcome');
        $this->assertRejected(fn () => $other->forceFill(['driver_confirmed_at' => now(), 'driver_disputed_at' => now()])->save(), 'confirm and dispute');

        $decided = FieldEventReview::factory()->create();
        $decided->forceFill(['needs_review' => false, 'review_outcome' => 'confirmed', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()])->save();
        $this->assertTrue($decided->fresh()->reviewer->is($reviewer));
    }

    public function test_review_event_fk_is_restrict(): void
    {
        $review = FieldEventReview::factory()->create();

        $this->assertRejected(fn () => DB::table('field_events')->where('id', $review->field_event_id)->delete(), 'event with a review');
    }

    public function test_assist_session_checks(): void
    {
        $issued = now()->startOfSecond();
        $driver = User::factory()->create();

        $this->assertRejected(
            fn () => FieldAssistSession::factory()->create(['supervisor_user_id' => $driver->id, 'driver_user_id' => $driver->id]),
            'supervisor assisting themselves'
        );
        $this->assertRejected(fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued]), 'zero length');
        $this->assertRejected(fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->subMinute()]), 'ends before start');
        $this->assertRejected(fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(15)->addSecond()]), 'over 15 minutes');
        $this->assertRejected(
            fn () => FieldAssistSession::factory()->create(['driver_confirmed_at' => now(), 'driver_disputed_at' => now()]),
            'confirm and dispute'
        );

        $this->assertNotNull(FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(15)])->id);
        $this->assertNotNull(FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addSecond()])->id);
    }

    public function test_assist_session_is_referenced_by_events_uploads_and_discards(): void
    {
        $session = FieldAssistSession::factory()->create();
        $event = FieldEvent::factory()->create(['assist_session_id' => $session->id]);
        $upload = FieldUpload::factory()->create(['assist_session_id' => $session->id]);
        $discard = FieldEventDiscard::factory()->create(['assist_session_id' => $session->id]);

        $this->assertTrue($session->events->first()->is($event));
        $this->assertTrue($session->uploads->first()->is($upload));
        $this->assertTrue($discard->assistSession->is($session));
        $this->assertTrue($event->assistSession->is($session));
        $this->assertTrue($session->supervisor instanceof User && $session->driver instanceof User);
        $this->assertRejected(fn () => DB::table('field_assist_sessions')->where('id', $session->id)->delete(), 'session with attributed rows');
        $this->assertRejected(fn () => DB::table('users')->where('id', $session->supervisor_user_id)->delete(), 'supervisor with a session');
    }

    public function test_device_is_unique_per_user_and_cascades_with_the_user(): void
    {
        $device = FieldDevice::factory()->create();

        $this->assertRejected(
            fn () => FieldDevice::factory()->create(['user_id' => $device->user_id, 'device_id' => $device->device_id]),
            'same device twice for one user'
        );
        $shared = FieldDevice::factory()->create(['device_id' => $device->device_id]);
        $this->assertNotSame($device->user_id, $shared->user_id);
        $this->assertFalse($device->isRevoked());

        $revoked = FieldDevice::factory()->revoked()->create();
        $this->assertTrue($revoked->isRevoked());
        $this->assertNotNull($revoked->revoker);

        DB::table('users')->where('id', $device->user_id)->delete();
        $this->assertNull(FieldDevice::find($device->id));
    }

    public function test_assignment_history_relations_and_cascade_from_trip(): void
    {
        $row = TripAssignmentHistory::factory()->removed(3)->create();

        $this->assertSame(3, $row->fresh()->removed_in_plan_version);
        $this->assertNotNull($row->removed_at);
        $this->assertTrue($row->trip->is(Trip::find($row->trip_id)));
        $this->assertNotNull($row->crewMember);
        $this->assertNotNull($row->user);

        $this->assertRejected(fn () => DB::table('crew_members')->where('id', $row->crew_member_id)->delete(), 'crew member with history');

        DB::table('trips')->where('id', $row->trip_id)->delete();
        $this->assertNull(TripAssignmentHistory::find($row->id));
    }

    public function test_assignment_history_allows_external_crew_without_login(): void
    {
        $row = TripAssignmentHistory::factory()->create(['user_id' => null]);

        $this->assertNull($row->fresh()->user_id);
    }

    public function test_security_columns_are_not_mass_assignable(): void
    {
        $event = new FieldEvent(['user_id' => 'x', 'status' => 'accepted', 'code' => 'x', 'received_at' => now(), 'assist_session_id' => 'x', 'token_id' => 1, 'device_id' => 'x', 'on_behalf' => true]);
        $this->assertSame([], $event->getAttributes());

        $upload = new FieldUpload(['user_id' => 'x', 'storage_path' => 'x', 'sha256' => 'x', 'attached_event_id' => 'x', 'assist_session_id' => 'x']);
        $this->assertSame([], $upload->getAttributes());

        $review = new FieldEventReview(['reviewed_by' => 'x', 'review_outcome' => 'confirmed', 'driver_confirmed_at' => now(), 'needs_review' => false]);
        $this->assertSame([], $review->getAttributes());

        $device = new FieldDevice(['user_id' => 'x', 'revoked_at' => now(), 'revoked_by' => 'x', 'token_id' => 1]);
        $this->assertSame([], $device->getAttributes());

        // Totally guarded models throw instead of silently discarding.
        $this->assertThrows(fn () => new FieldAssistSession(['supervisor_user_id' => 'x', 'expires_at' => now()]), MassAssignmentException::class);
        $this->assertThrows(fn () => new TripAssignmentHistory(['trip_id' => 'x', 'removed_at' => now()]), MassAssignmentException::class);
    }

    public function test_up_down_up_round_trip(): void
    {
        $this->migration()->down();
        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), "$table dropped");
        }

        $this->migration()->up();
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "$table recreated");
        }
        $this->assertNotNull(FieldEvent::factory()->create()->id);
    }

    public function test_down_refuses_while_any_table_has_rows(): void
    {
        foreach ([
            'field_events' => fn () => FieldEvent::factory()->create(),
            'field_uploads' => fn () => FieldUpload::factory()->create(),
            'field_event_discards' => fn () => FieldEventDiscard::factory()->create(),
            'field_devices' => fn () => FieldDevice::factory()->create(),
            'trip_assignment_history' => fn () => TripAssignmentHistory::factory()->create(),
            'field_event_reviews' => fn () => FieldEventReview::factory()->create(),
            'field_assist_sessions' => fn () => FieldAssistSession::factory()->create(),
        ] as $table => $make) {
            $make();
            try {
                $this->migration()->down();
                $this->fail("down() must refuse while $table has rows");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('018b down refused', $e->getMessage());
            }
            $this->assertTrue(Schema::hasTable($table));
            DB::table($table)->delete();
            // The factory made rows in other tables too (trips, users); only the field tables matter for the guard.
            foreach (['field_event_reviews', 'field_uploads', 'field_event_discards', 'field_events', 'field_assist_sessions', 'field_devices', 'trip_assignment_history'] as $t) {
                DB::table($t)->delete();
            }
        }

        $this->migration()->down();
        $this->migration()->up();
        $this->assertTrue(Schema::hasTable('field_events'));
    }
}
