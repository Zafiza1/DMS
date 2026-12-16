<?php

namespace Tests\Feature\Pg;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\Support\PgTestCase;
use Tests\Support\SuspendsHardening;

/** T-044: PostgreSQL-only parts of migration 018b (column types, named CHECKs, partial indexes, FK actions, down guard). */
#[Group('pgsql')]
#[Group('pg-owner')]
class FieldTablesPgTest extends PgTestCase
{
    use DatabaseTransactions, SuspendsHardening;

    private const TABLES = ['field_events', 'field_uploads', 'field_event_discards', 'field_devices', 'trip_assignment_history', 'field_event_reviews', 'field_assist_sessions'];

    /** Runs the statement in a savepoint so the aborted statement does not poison the test transaction. */
    private function assertSqlState(string $state, callable $statement, string $message): void
    {
        try {
            DB::transaction($statement);
            $this->fail($message);
        } catch (QueryException $e) {
            $this->assertSame($state, $e->errorInfo[0] ?? null, $message.': '.$e->getMessage());
        }
    }

    private function columns(string $table)
    {
        return collect(DB::select(
            "select column_name, data_type, character_maximum_length l, is_nullable n, column_default d
             from information_schema.columns where table_schema = 'public' and table_name = ?", [$table]
        ))->keyBy('column_name');
    }

    public function test_column_types_match_the_schema_doc(): void
    {
        $e = $this->columns('field_events');
        foreach (['id', 'user_id', 'client_event_id', 'trip_id', 'stop_id', 'on_behalf_of', 'device_id', 'assist_session_id', 'resend_of_event_id'] as $c) {
            $this->assertSame('uuid', $e[$c]->data_type, "field_events.$c");
        }
        $this->assertSame('json', $e['payload']->data_type);
        $this->assertSame('character', $e['payload_hash']->data_type);
        $this->assertSame(64, (int) $e['payload_hash']->l);
        $this->assertSame('bigint', $e['token_id']->data_type);
        $this->assertSame('YES', $e['token_id']->n);
        $this->assertSame('boolean', $e['on_behalf']->data_type);
        $this->assertSame('boolean', $e['late_after_token_expiry']->data_type);
        $this->assertSame(20, (int) $e['type']->l);
        $this->assertSame(10, (int) $e['status']->l);
        $this->assertSame(40, (int) $e['code']->l);
        $this->assertSame(255, (int) $e['message']->l);
        $this->assertSame('integer', $e['plan_version']->data_type);
        $this->assertSame('NO', $e['received_at']->n);
        $this->assertSame('timestamp without time zone', $e['received_at']->data_type);

        $u = $this->columns('field_uploads');
        $this->assertSame('uuid', $u['stop_id']->data_type);
        $this->assertSame('NO', $u['stop_id']->n);
        $this->assertSame(500, (int) $u['storage_path']->l);
        $this->assertSame(40, (int) $u['mime']->l);
        $this->assertSame('integer', $u['size_bytes']->data_type);
        $this->assertSame(64, (int) $u['sha256']->l);
        $this->assertSame('YES', $u['captured_at']->n);
        $this->assertSame('YES', $u['attached_event_id']->n);

        $d = $this->columns('field_event_discards');
        $this->assertSame(30, (int) $d['reason_code']->l);
        $this->assertSame('YES', $d['reason_text']->n);

        $r = $this->columns('field_event_reviews');
        $this->assertSame('boolean', $r['needs_review']->data_type);
        $this->assertStringContainsString('true', $r['needs_review']->d);
        $this->assertSame(12, (int) $r['review_outcome']->l);

        $a = $this->columns('field_assist_sessions');
        $this->assertSame('uuid', $a['device_id']->data_type);
        $this->assertSame('NO', $a['expires_at']->n);

        $dev = $this->columns('field_devices');
        $this->assertSame('bigint', $dev['token_id']->data_type);
        $this->assertSame(120, (int) $dev['device_name']->l);
        $this->assertSame(120, (int) $dev['revoke_reason']->l);

        $h = $this->columns('trip_assignment_history');
        $this->assertSame(10, (int) $h['role']->l);
        $this->assertSame('integer', $h['removed_in_plan_version']->data_type);
        $this->assertSame('YES', $h['user_id']->n);
    }

    public function test_named_checks_exist(): void
    {
        $names = collect(DB::select("select conname from pg_constraint where contype = 'c' and conrelid::regclass::text = any(?)", ['{'.implode(',', self::TABLES).'}']))->pluck('conname')->all();

        foreach ([
            'field_events_type_check', 'field_events_status_check', 'field_events_on_behalf_check', 'field_events_code_check',
            'field_uploads_kind_check', 'field_uploads_mime_check', 'field_uploads_size_check', 'field_uploads_dimensions_check',
            'field_event_reviews_outcome_reviewer_check', 'field_assist_sessions_ended_after_issued_check',
            'field_assist_sessions_confirmed_after_issued_check', 'field_assist_sessions_disputed_after_issued_check',
            'field_event_discards_reason_code_check',
            'field_event_reviews_outcome_check', 'field_event_reviews_reviewer_pair_check', 'field_event_reviews_confirm_or_dispute_check',
            'field_assist_sessions_not_self_check', 'field_assist_sessions_ttl_check', 'field_assist_sessions_confirm_or_dispute_check',
        ] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_checks_reject_with_23514(): void
    {
        $this->assertSqlState('23514', fn () => FieldEvent::factory()->create(['type' => 'trip.cancel']), 'type');
        $this->assertSqlState('23514', fn () => FieldEvent::factory()->create(['status' => 'duplicate']), 'status');
        $this->assertSqlState('23514', fn () => FieldEvent::factory()->create(['status' => 'rejected']), 'code needed');
        $this->assertSqlState('23514', fn () => FieldEvent::factory()->create(['on_behalf' => true]), 'on_behalf without crew member');
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['kind' => 'video']), 'kind');
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['mime' => 'image/gif']), 'mime');
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['size_bytes' => 0]), 'size');
        $this->assertSqlState('23514', fn () => FieldEventDiscard::factory()->create(['reason_code' => 'BORED']), 'reason');
        $this->assertSqlState('23514', fn () => FieldEventReview::factory()->create(['review_outcome' => 'maybe']), 'outcome');
        $this->assertSqlState('23514', fn () => FieldEventReview::factory()->create(['reviewed_by' => User::factory()->create()->id]), 'reviewer pair');
        $this->assertSqlState('23514', fn () => FieldEventReview::factory()->create(['driver_confirmed_at' => now(), 'driver_disputed_at' => now()]), 'confirm and dispute');
    }

    public function test_new_review_checks_boundaries(): void
    {
        $this->assertSame(1, FieldUpload::factory()->create(['size_bytes' => 1, 'width' => 1, 'height' => 1])->size_bytes);
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['size_bytes' => 0]), 'size 0');
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['width' => 0]), 'width 0');
        $this->assertSqlState('23514', fn () => FieldUpload::factory()->create(['height' => -1]), 'height negative');

        $first = FieldUpload::factory()->create();
        $this->assertSqlState('23505', fn () => FieldUpload::factory()->create(['storage_path' => $first->storage_path]), 'shared storage path');

        $this->assertSqlState('23514', fn () => FieldEventReview::factory()->create(['review_outcome' => 'confirmed']), 'outcome without reviewer');
        $reviewer = User::factory()->create();
        $this->assertNotNull(FieldEventReview::factory()->create(['review_outcome' => 'confirmed', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now()])->id);

        $issued = now()->startOfSecond();
        foreach (['ended_at', 'driver_confirmed_at', 'driver_disputed_at'] as $column) {
            $this->assertSqlState('23514', fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(10), $column => $issued->copy()->subSecond()]), "$column before issue");
            $this->assertNotNull(FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(10), $column => $issued])->id);
        }
    }

    public function test_guarded_columns_persist_on_postgres_through_force_fill(): void
    {
        $event = (new FieldEvent)->forceFill([
            'user_id' => User::factory()->create()->id, 'client_event_id' => (string) Str::uuid(), 'trip_id' => Trip::factory()->create()->id,
            'type' => 'trip.start', 'plan_version' => 1, 'payload' => ['a' => 1], 'payload_hash' => str_repeat('b', 64), 'status' => 'accepted',
            'client_at' => now(), 'received_at' => now(), 'token_id' => 99, 'device_id' => (string) Str::uuid(), 'clock_skew_ms' => 5,
        ]);
        $event->save();

        $this->assertSame(99, FieldEvent::find($event->id)->token_id);
        $this->assertArrayNotHasKey('device_id', FieldEvent::find($event->id)->toArray());
    }

    public function test_assist_session_limit_is_15_minutes_and_not_self(): void
    {
        $issued = now()->startOfSecond();
        $driver = User::factory()->create();

        $this->assertSqlState('23514', fn () => FieldAssistSession::factory()->create(['supervisor_user_id' => $driver->id, 'driver_user_id' => $driver->id]), 'self assist');
        $this->assertSqlState('23514', fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued]), 'zero length');
        $this->assertSqlState('23514', fn () => FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(15)->addSecond()]), 'over 15 minutes');
        $this->assertSqlState('23514', fn () => FieldAssistSession::factory()->create(['driver_confirmed_at' => now(), 'driver_disputed_at' => now()]), 'confirm and dispute');
        $this->assertNotNull(FieldAssistSession::factory()->create(['issued_at' => $issued, 'expires_at' => $issued->copy()->addMinutes(15)])->id);
    }

    public function test_unique_violations_are_23505(): void
    {
        $event = FieldEvent::factory()->create();
        $this->assertSqlState('23505', fn () => FieldEvent::factory()->create(['user_id' => $event->user_id, 'client_event_id' => $event->client_event_id]), 'event idempotency');

        $upload = FieldUpload::factory()->create();
        $this->assertSqlState('23505', fn () => FieldUpload::factory()->create(['user_id' => $upload->user_id, 'client_upload_id' => $upload->client_upload_id]), 'upload idempotency');

        $discard = FieldEventDiscard::factory()->create();
        $this->assertSqlState('23505', fn () => FieldEventDiscard::factory()->create(['user_id' => $discard->user_id, 'client_event_id' => $discard->client_event_id]), 'discard idempotency');

        $review = FieldEventReview::factory()->create();
        $this->assertSqlState('23505', fn () => FieldEventReview::factory()->create(['field_event_id' => $review->field_event_id]), 'one review per event');

        $device = FieldDevice::factory()->create();
        $this->assertSqlState('23505', fn () => FieldDevice::factory()->create(['user_id' => $device->user_id, 'device_id' => $device->device_id]), 'device per user');
    }

    public function test_partial_unique_signature_index_and_review_queue_index(): void
    {
        $defs = collect(DB::select("select indexname, indexdef from pg_indexes where schemaname = 'public' and tablename in ('field_uploads','field_event_reviews')"))->pluck('indexdef', 'indexname');

        $this->assertStringContainsString('UNIQUE', $defs['uq_fu_signature']);
        $this->assertStringContainsString("kind)::text = 'signature'", $defs['uq_fu_signature']);
        $this->assertStringContainsString('WHERE needs_review', $defs['field_event_reviews_needs_review_index']);

        $first = FieldUpload::factory()->signature()->create();
        FieldUpload::factory()->count(6)->create(['trip_id' => $first->trip_id, 'stop_id' => $first->stop_id]);
        $this->assertSqlState('23505', fn () => FieldUpload::factory()->signature()->create(['trip_id' => $first->trip_id, 'stop_id' => $first->stop_id]), 'second signature');
    }

    public function test_documented_indexes_exist(): void
    {
        $names = collect(DB::select("select indexname from pg_indexes where schemaname = 'public'"))->pluck('indexname')->all();

        foreach ([
            'field_events_trip_id_received_at_index', 'field_events_trip_id_status_index', 'field_events_user_id_received_at_index',
            'field_uploads_trip_id_stop_id_index', 'uq_field_uploads_storage_path', 'field_event_discards_trip_id_received_at_index',
            'field_assist_sessions_driver_user_id_issued_at_index', 'field_assist_sessions_supervisor_user_id_issued_at_index', 'field_assist_sessions_device_id_index',
            'field_devices_device_id_index', 'trip_assignment_history_user_id_trip_id_index',
        ] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_foreign_key_actions(): void
    {
        $actions = collect(DB::select(
            "select conrelid::regclass::text t, a.attname col, confdeltype d
             from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = any(c.conkey)
             where contype = 'f' and conrelid::regclass::text = any(?)", ['{'.implode(',', self::TABLES).'}']
        ))->mapWithKeys(fn ($r) => [$r->t.'.'.$r->col => $r->d]);

        // 'a' = no action, 'r' = restrict, 'c' = cascade. Every FK must be RESTRICT except the two documented cascades.
        $cascades = ['field_devices.user_id']; // T-046 (021): trip_assignment_history.trip_id is RESTRICT now
        foreach ($actions as $key => $action) {
            $this->assertSame(in_array($key, $cascades, true) ? 'c' : 'r', $action, $key);
        }
        $this->assertCount(count($cascades), $actions->filter(fn ($a) => $a === 'c'));
        $this->assertArrayNotHasKey('field_events.token_id', $actions->all());
        $this->assertArrayNotHasKey('field_events.device_id', $actions->all());
        $this->assertArrayNotHasKey('field_assist_sessions.device_id', $actions->all());
        $this->assertArrayNotHasKey('field_event_discards.client_event_id', $actions->all());
    }

    public function test_restrict_and_cascade_behave_on_the_database(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        // The FK actions asserted below are those of the migration in isolation (021 suspended); the deployed contract is in AttributionFkTest.
        $event = FieldEvent::factory()->create();
        $this->assertSqlState('23503', fn () => DB::table('trips')->where('id', $event->trip_id)->delete(), 'trip with events');
        $this->assertSqlState('23503', fn () => DB::table('users')->where('id', $event->user_id)->delete(), 'user with events');

        $review = FieldEventReview::factory()->create();
        $this->assertSqlState('23503', fn () => DB::table('field_events')->where('id', $review->field_event_id)->delete(), 'event with review');

        $session = FieldAssistSession::factory()->create();
        FieldEvent::factory()->create(['assist_session_id' => $session->id]);
        $this->assertSqlState('23503', fn () => DB::table('field_assist_sessions')->where('id', $session->id)->delete(), 'session with events');

        $history = TripAssignmentHistory::factory()->create();
        $this->assertSqlState('23503', fn () => DB::table('crew_members')->where('id', $history->crew_member_id)->delete(), 'crew with history');
        DB::table('trips')->where('id', $history->trip_id)->delete();
        $this->assertNull(TripAssignmentHistory::find($history->id));

        $device = FieldDevice::factory()->create();
        DB::table('users')->where('id', $device->user_id)->delete();
        $this->assertNull(FieldDevice::find($device->id));
    }

    public function test_non_uuid_references_are_rejected_by_the_uuid_type(): void
    {
        $this->assertSqlState('22P02', fn () => DB::table('field_devices')->insert([
            'id' => (string) Str::uuid(), 'device_id' => 'not-a-uuid', 'user_id' => User::factory()->create()->id,
            'first_seen_at' => now(), 'last_seen_at' => now(),
        ]), 'device_id must be a uuid');
    }

    public function test_json_payload_round_trips_and_uuid_lookups_work(): void
    {
        $event = FieldEvent::factory()->create(['payload' => ['lines' => [['sku' => 'A', 'qty' => 2]]]]);

        $this->assertSame(2, $event->fresh()->payload['lines'][0]['qty']);
        $this->assertSame(1, FieldEvent::where('trip_id', $event->trip_id)->where('status', 'accepted')->count());
        $this->assertSame($event->id, FieldEvent::where('trip_id', $event->trip_id)->value('id'));
    }

    public function test_down_refuses_with_rows_then_round_trips_when_empty(): void
    {
        $this->suspendHardening(); // T-046: this test exercises the migration as it was written
        $migration = require database_path('migrations/2026_12_05_180000_018b_create_field_tables.php');

        $event = FieldEvent::factory()->create();
        try {
            $migration->down();
            $this->fail('down() must refuse while rows exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('018b down refused', $e->getMessage());
        }

        // PostgreSQL DDL is transactional: the drop and re-create below are rolled back with the test.
        DB::table('field_events')->where('id', $event->id)->delete();
        $migration->down();
        foreach (self::TABLES as $table) {
            $this->assertFalse(DB::selectOne('select to_regclass(?) as r', ['public.'.$table])->r !== null, "$table dropped");
        }
        $migration->up();
        foreach (self::TABLES as $table) {
            $this->assertNotNull(DB::selectOne('select to_regclass(?) as r', ['public.'.$table])->r, "$table recreated");
        }
    }
}
