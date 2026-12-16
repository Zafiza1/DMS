<?php

namespace Tests\Feature;

use App\Domain\Field\Models\FieldAssistSession;
use App\Domain\Field\Models\FieldDevice;
use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventReview;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Models\TripAssignmentHistory;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Identity\Models\RoleMigrationBatch;
use App\Domain\Planning\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\ProtectedRows;
use Tests\TestCase;

/** T-046: column-guarded tables (only the listed columns change, NULL -> value where stated), roles, grants of roles, trips. */
#[Group('pg-owner')]
class ImmutableColumnsTest extends TestCase
{
    use ProtectedRows, RefreshDatabase;

    private function row(string $table, string $id)
    {
        return fn () => DB::table($table)->where('id', $id);
    }

    public function test_field_uploads_only_attached_event_id_goes_from_null_to_value(): void
    {
        $upload = FieldUpload::factory()->create();
        $q = $this->row('field_uploads', $upload->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['storage_path' => 'field/other.jpg']), 'storage_path');
        $this->assertTriggerRefuses(fn () => $q()->update(['sha256' => str_repeat('a', 64)]), 'sha256');
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');

        $event = FieldEvent::factory()->create();
        $q()->update(['attached_event_id' => $event->id]);
        $this->assertSame($event->id, $q()->value('attached_event_id'));
        $this->assertTriggerRefuses(fn () => $q()->update(['attached_event_id' => null]), 'detach');
        $this->assertTriggerRefuses(fn () => $q()->update(['attached_event_id' => FieldEvent::factory()->create()->id]), 're-attach');
    }

    public function test_field_event_reviews_decisions_are_written_once(): void
    {
        $review = FieldEventReview::factory()->create();
        $q = $this->row('field_event_reviews', $review->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['field_event_id' => FieldEvent::factory()->create()->id]), 'field_event_id');
        $this->assertTriggerRefuses(fn () => $q()->update(['created_at' => now()->subYear()]), 'created_at');

        $reviewer = User::factory()->create();
        $q()->update(['needs_review' => false, 'review_outcome' => 'confirmed', 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'updated_at' => now()]);
        $this->assertTriggerRefuses(fn () => $q()->update(['needs_review' => true]), 'needs_review back to true');
        $this->assertTriggerRefuses(fn () => $q()->update(['review_outcome' => 'dismissed']), 'outcome changed');
        $this->assertTriggerRefuses(fn () => $q()->update(['reviewed_by' => User::factory()->create()->id]), 'reviewer changed');

        $q()->update(['driver_disputed_at' => now(), 'dispute_note' => 'bukan saya']);
        $this->assertTriggerRefuses(fn () => $q()->update(['dispute_note' => 'diubah']), 'dispute note rewritten');
        $q()->update(['updated_at' => now()->addMinute()]);
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');
    }

    public function test_field_assist_sessions_only_end_and_driver_response_columns_change_once(): void
    {
        $session = FieldAssistSession::factory()->create();
        $q = $this->row('field_assist_sessions', $session->id);

        foreach (['expires_at' => now()->addMinutes(5), 'issued_at' => now()->subMinute(), 'device_id' => (string) Str::uuid()] as $column => $value) {
            $this->assertTriggerRefuses(fn () => $q()->update([$column => $value]), $column);
        }
        $q()->update(['ended_at' => $session->issued_at->copy()->addMinute()]);
        $this->assertTriggerRefuses(fn () => $q()->update(['ended_at' => $session->issued_at->copy()->addMinutes(2)]), 'ended_at twice');
        $q()->update(['driver_confirmed_at' => $session->issued_at->copy()->addMinute()]);
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');
    }

    public function test_field_devices_keep_identity_columns_and_stay_mutable_otherwise(): void
    {
        $device = FieldDevice::factory()->create();
        $q = $this->row('field_devices', $device->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['user_id' => User::factory()->create()->id]), 'user_id');
        $this->assertTriggerRefuses(fn () => $q()->update(['device_id' => (string) Str::uuid()]), 'device_id');
        $this->assertTriggerRefuses(fn () => $q()->update(['first_seen_at' => now()->subYear()]), 'first_seen_at');

        $q()->update(['last_seen_at' => now()->addMinute(), 'device_name' => 'Baru', 'revoked_at' => now(), 'revoke_reason' => 'hilang']);
        $this->assertSame('Baru', $q()->value('device_name'));
    }

    public function test_trip_assignment_history_only_removed_columns_change_once(): void
    {
        $row = TripAssignmentHistory::factory()->create();
        $q = $this->row('trip_assignment_history', $row->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['role' => 'helper']), 'role');
        $this->assertTriggerRefuses(fn () => $q()->update(['assigned_at' => now()]), 'assigned_at');
        $q()->update(['removed_at' => now(), 'removed_in_plan_version' => 2]);
        $this->assertTriggerRefuses(fn () => $q()->update(['removed_in_plan_version' => 3]), 'removed twice');
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');
        // A trip that has history cannot be deleted (RESTRICT, decision of 021), a draft trip without history can.
        $this->assertSame(1, DB::table('trips')->where('id', $row->trip_id)->count());
    }

    public function test_role_change_request_content_is_immutable_and_status_only_moves_forward(): void
    {
        $request = RoleChangeRequest::factory()->create();
        $q = $this->row('role_change_requests', $request->id);

        foreach ([
            'add_roles' => '["admin"]', 'remove_roles' => '["x"]', 'reason' => 'changed after confirm', 'change_type' => 'credentials',
            'requires_confirmation' => true, 'expires_at' => now()->addYear(), 'target_user_id' => User::factory()->create()->id,
            'requested_by' => User::factory()->create()->id, 'payload' => '{"a":1}',
        ] as $column => $value) {
            $this->assertTriggerRefuses(fn () => $q()->update([$column => $value]), $column);
        }

        $decider = User::factory()->create();
        $q()->update(['status' => 'applied', 'decided_by' => $decider->id, 'decided_at' => now(), 'updated_at' => now()]);
        $this->assertTriggerRefuses(fn () => $q()->update(['status' => 'rejected']), 'final status changed');
        $this->assertTriggerRefuses(fn () => $q()->update(['status' => 'pending']), 'status back to pending');
        $this->assertTriggerRefuses(fn () => $q()->update(['decided_by' => User::factory()->create()->id]), 'decider changed');
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');

        $expired = RoleChangeRequest::factory()->create();
        $this->row('role_change_requests', $expired->id)()->update(['status' => 'expired']);
        $this->assertSame('expired', $this->row('role_change_requests', $expired->id)()->value('status'));
    }

    public function test_role_migration_batch_sign_offs_are_written_once(): void
    {
        $batch = RoleMigrationBatch::factory()->create();
        $q = $this->row('role_migration_batches', $batch->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['label' => 'renamed']), 'label');
        $this->assertTriggerRefuses(fn () => $q()->update(['taken_at' => now()->subYear()]), 'taken_at');
        $manager = User::factory()->create();
        $q()->update(['signed_off_by_manager' => $manager->id]);
        $this->assertTriggerRefuses(fn () => $q()->update(['signed_off_by_manager' => User::factory()->create()->id]), 'sign-off replaced');
        $q()->update(['status' => 'closed', 'notes' => 'done']);
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');
    }

    public function test_checklist_item_changes_only_decision_columns_change(): void
    {
        $change = $this->checklistChange();
        $q = $this->row('checklist_item_changes', $change->id);

        $this->assertTriggerRefuses(fn () => $q()->update(['proposed' => '{"critical":false}']), 'proposed');
        $this->assertTriggerRefuses(fn () => $q()->update(['requested_by' => User::factory()->create()->id]), 'requested_by');
        $q()->update(['status' => 'confirmed', 'decided_by' => User::factory()->create()->id, 'decided_at' => now()]);
        $this->assertTriggerRefuses(fn () => $q()->update(['status' => 'pending']), 'status back');
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete');
    }

    public function test_roles_code_is_immutable_retirement_is_forward_only_and_roles_are_not_deletable(): void
    {
        $role = $this->insertRole('legacy-x');
        $q = $this->row('roles', $role);

        $this->assertTriggerRefuses(fn () => $q()->update(['code' => 'reused']), 'code');
        $q()->update(['name' => 'Renamed', 'channel' => 'none', 'retired_at' => now()]);
        $this->assertTriggerRefuses(fn () => $q()->update(['retired_at' => null]), 'un-retire');
        $this->assertTriggerRefuses(fn () => $q()->update(['retired_at' => now()->addDay()]), 'retired_at moved');
        $this->assertTriggerRefuses(fn () => $q()->delete(), 'delete of a retired role');
        $this->assertTriggerRefuses(fn () => $this->row('roles', $this->insertRole('live-y'))()->delete(), 'delete of a live role');

        // The 020 rollback clears retired_at only while a batch is marked rolled_back (DB 13.3 step c).
        RoleMigrationBatch::factory()->create(['status' => 'rolled_back']);
        $q()->update(['retired_at' => null]);
        $this->assertNull($q()->value('retired_at'));
    }

    public function test_user_role_refuses_self_grants_and_retired_roles_except_snapshot_restore(): void
    {
        $user = User::factory()->create();
        $live = $this->insertRole('live-z');
        $retired = $this->insertRole('retired-z', ['retired_at' => now()]);

        $this->assertTriggerRefuses(fn () => DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $live, 'granted_by' => $user->id]), 'self grant');
        $this->assertTriggerRefuses(fn () => DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $retired]), 'retired role');

        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $live, 'granted_by' => User::factory()->create()->id]);

        $batch = RoleMigrationBatch::factory()->create();
        DB::table('user_role_snapshots')->insert(['batch_id' => $batch->id, 'user_id' => $user->id, 'role_id' => $retired]);
        DB::table('user_role')->insert(['user_id' => $user->id, 'role_id' => $retired]);
        $this->assertSame(2, DB::table('user_role')->where('user_id', $user->id)->count());
    }

    public function test_trips_can_be_deleted_only_while_their_plan_is_a_draft(): void
    {
        $draft = Trip::factory()->create();
        DB::table('trips')->where('id', $draft->id)->delete();
        $this->assertSame(0, DB::table('trips')->where('id', $draft->id)->count());

        $live = Trip::factory()->create();
        DB::table('distribution_plans')->where('id', $live->plan_id)->update(['status' => 'cancelled']);
        $this->assertTriggerRefuses(fn () => DB::table('trips')->where('id', $live->id)->delete(), 'trip of a non-draft plan');
    }
}
