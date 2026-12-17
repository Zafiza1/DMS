<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Admin\Services\RoleChangeService;
use App\Domain\Identity\Admin\Services\SetupMode;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\SuspendsHardening;

/** T-053 security review fixes and APR-0012: SEC-T053-01, -02, -03, -04, -06, -07, -08, -09. */
class Apr0012Test extends AdminTestCase
{
    /** These cases cover the four-eyes mode (DMS_ADMIN_FOUR_EYES=true, APR-0018). */
    protected bool $fourEyes = true;

    use SuspendsHardening;

    private const NEW_PASS = 'a-very-long-new-pass-1';

    private function roles(User $actor, User $target, array $body)
    {
        return $this->as($actor)->postJson("/api/v1/admin/users/{$target->id}/roles", $body + ['reason' => 'Penugasan baru']);
    }

    // SEC-T053-01 -----------------------------------------------------------------------------------------------

    public function test_credential_secrets_live_in_pending_credentials_and_payload_is_never_updated(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);

        $res = $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['password' => self::NEW_PASS, 'email' => 'new.mgr@example.test'])->assertStatus(202);
        $id = $res->json('changeId');
        $this->assertEqualsCanonicalizing(['email', 'password'], $res->json('change.fields'));

        $row = DB::table('role_change_requests')->where('id', $id)->first();
        $this->assertSame('{"action":"credential_change"}', $row->payload);
        $this->assertStringNotContainsString('hash', $row->payload);
        $this->assertSame(1, DB::table('pending_credentials')->where('role_change_request_id', $id)->count());
        $this->assertStringNotContainsString(self::NEW_PASS, json_encode(DB::table('pending_credentials')->get()));

        $this->as($other)->postJson("/api/v1/admin/role-changes/{$id}/confirm")->assertOk();
        $this->assertSame('{"action":"credential_change"}', DB::table('role_change_requests')->where('id', $id)->value('payload'), 'payload untouched by the decision');
        $this->assertSame(0, DB::table('pending_credentials')->count(), 'credentials deleted once decided');
        $fresh = $manager->fresh();
        $this->assertSame('new.mgr@example.test', $fresh->email);
        $this->assertTrue(Hash::check(self::NEW_PASS, $fresh->password));
    }

    public function test_pending_credentials_deleted_on_reject_cancel_and_expiry(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        foreach (['reject', 'cancel', 'expire'] as $how) {
            $manager = $this->userWith(Role::MANAGER);
            if ($how === 'expire') {
                $this->travel(-(RoleChangeService::TTL_HOURS + 1))->hours(); // expires_at is immutable (T-046 guard): create it in the past
            }
            $id = $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['password' => self::NEW_PASS])->assertStatus(202)->json('changeId');
            $this->travelBack();
            $this->assertSame(1, DB::table('pending_credentials')->count());
            if ($how === 'reject') {
                $this->as($other)->postJson("/api/v1/admin/role-changes/{$id}/reject")->assertOk();
            } elseif ($how === 'cancel') {
                $this->as($sa)->postJson("/api/v1/admin/role-changes/{$id}/cancel")->assertOk();
            } else {
                Artisan::call('dms:expire-role-changes');
                $this->assertSame('expired', RoleChangeRequest::findOrFail($id)->status);
            }
            $this->assertSame(0, DB::table('pending_credentials')->count(), $how);
            $this->assertSame('{"action":"credential_change"}', DB::table('role_change_requests')->where('id', $id)->value('payload'), $how);
        }
    }

    // SEC-T053-02 -----------------------------------------------------------------------------------------------

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_deleting_audit_rows_cannot_reopen_setup_mode(): void
    {
        ['sa' => $sas, 'mg' => $mgs] = $this->withTwoOfEach();
        $this->assertSame(0, Artisan::call('dms:close-setup-mode', ['--manager-signoff' => $mgs[0]->email, '--super-admin-signoff' => $sas[0]->email]));
        $this->assertSame(1, AuditLog::where('action', 'system.setup_closed')->count());
        $this->assertSame(1, DB::table('setup_mode_closures')->count(), 'flag and audit row written together');

        $this->suspendHardening(); // audit_logs is append-only (T-046): this simulates a retention purge, which the flag must survive
        AuditLog::where('action', 'system.setup_closed')->delete();
        $this->assertTrue(SetupMode::isClosed());
        $this->as($sas[0])->postJson("/api/v1/admin/users/{$mgs[1]->id}/roles", ['remove' => ['manager'], 'reason' => 'alasan ok'])
            ->assertStatus(409)->assertJsonPath('error.code', 'LAST_PRIVILEGED_ROLE');
    }

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_unreadable_flag_fails_closed(): void
    {
        $this->assertTrue(SetupMode::isOpen());
        Schema::drop('setup_mode_closures');
        $this->assertTrue(SetupMode::isClosed());
    }

    public function test_flag_table_holds_one_row_only(): void
    {
        $u = User::factory()->create();
        $row = ['closed_at' => now(), 'manager_signoff_id' => $u->id, 'super_admin_signoff_id' => $u->id, 'super_admin_count' => 2, 'manager_count' => 2];
        DB::table('setup_mode_closures')->insert($row + ['id' => 1]);
        $this->expectException(QueryException::class);
        DB::table('setup_mode_closures')->insert($row + ['id' => 2]);
    }

    // SEC-T053-03 -----------------------------------------------------------------------------------------------

    public function test_any_role_change_on_a_privileged_target_needs_four_eyes(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $superAdmin = $this->userWith(Role::SUPER_ADMIN);

        foreach ([$manager, $superAdmin] as $target) {
            $before = $this->codes($target);
            $id = $this->roles($sa, $target, ['add' => ['dist_admin']])->assertStatus(202)->assertJsonPath('status', 'pending_confirmation')->json('changeId');
            $this->assertSame($before, $this->codes($target), 'not applied without a second person');
            $this->as($other)->postJson("/api/v1/admin/role-changes/{$id}/confirm")->assertOk();
            $this->assertContains('dist_admin', $this->codes($target));
        }
    }

    public function test_non_privileged_target_without_privileged_grant_still_applies_at_once(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $this->roles($sa, $target, ['add' => ['dist_admin']])->assertOk();
        $this->assertSame(['dist_admin', 'supervisor'], $this->codes($target));
    }

    // SEC-T053-04 -----------------------------------------------------------------------------------------------

    public function test_created_user_must_change_password_and_is_blocked_until_then(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $this->as($sa)->postJson('/api/v1/admin/users', ['name' => 'Budi', 'username' => 'budi', 'role' => 'dist_admin', 'email' => 'budi@example.test', 'password' => self::NEW_PASS])->assertCreated();
        $user = User::where('email', 'budi@example.test')->firstOrFail();
        $this->assertTrue($user->must_change_password);

        $login = $this->postJson('/api/v1/auth/login', ['email' => 'budi@example.test', 'password' => self::NEW_PASS])->assertOk()->assertJsonPath('user.mustChangePassword', true);
        $headers = ['Authorization' => 'Bearer '.$login->json('token')];

        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->getJson('/api/v1/requests')->assertStatus(403)->assertJsonPath('error.code', 'PASSWORD_CHANGE_REQUIRED');
        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('user.mustChangePassword', true);

        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->postJson('/api/v1/auth/change-password', ['current_password' => self::NEW_PASS, 'password' => 'another-long-pass-22'])
            ->assertOk()->assertJsonPath('user.mustChangePassword', false);
        $this->assertFalse($user->fresh()->must_change_password);

        $this->app['auth']->forgetGuards();
        $this->withHeaders($headers)->getJson('/api/v1/request-types')->assertOk();
    }

    public function test_confirmed_credential_change_sets_the_flag_and_user_change_clears_it(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $this->assertFalse($manager->fresh()->must_change_password);

        $id = $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['password' => self::NEW_PASS])->assertStatus(202)->json('changeId');
        $this->assertFalse($manager->fresh()->must_change_password, 'not until confirmed');
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$id}/confirm")->assertOk();
        $this->assertTrue($manager->fresh()->must_change_password);

        $ordinary = $this->userWith(Role::SUPERVISOR);
        $this->as($sa)->patchJson("/api/v1/admin/users/{$ordinary->id}", ['password' => self::NEW_PASS])->assertOk();
        $this->assertTrue($ordinary->fresh()->must_change_password);

        $this->as($ordinary->fresh())->postJson('/api/v1/auth/change-password', ['current_password' => 'wrong-password-123', 'password' => 'another-long-pass-22'])->assertStatus(422);
        $this->as($ordinary->fresh())->postJson('/api/v1/auth/change-password', ['current_password' => self::NEW_PASS, 'password' => 'another-long-pass-22'])->assertOk();
        $this->assertFalse($ordinary->fresh()->must_change_password);
    }

    public function test_name_change_does_not_set_the_flag(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $ordinary = $this->userWith(Role::SUPERVISOR);
        $this->as($sa)->patchJson("/api/v1/admin/users/{$ordinary->id}", ['name' => 'Nama Baru'])->assertOk();
        $this->assertFalse($ordinary->fresh()->must_change_password);
    }

    // SEC-T053-06 -----------------------------------------------------------------------------------------------

    public function test_reactivating_a_privileged_user_is_four_eyes_and_an_ordinary_user_is_immediate(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $manager->forceFill(['is_active' => false])->save();

        $res = $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['is_active' => true])->assertStatus(202);
        $this->assertSame('reactivate', $res->json('change.changeType'));
        $this->assertFalse($manager->fresh()->is_active);
        $this->as($other)->postJson("/api/v1/admin/role-changes/{$res->json('changeId')}/confirm")->assertOk();
        $this->assertTrue($manager->fresh()->is_active);
        $this->assertSame(1, AuditLog::where('action', 'user.reactivated')->count());

        $ordinary = $this->userWith(Role::SUPERVISOR);
        $ordinary->forceFill(['is_active' => false])->save();
        $this->as($sa)->patchJson("/api/v1/admin/users/{$ordinary->id}", ['is_active' => true])->assertOk();
        $this->assertTrue($ordinary->fresh()->is_active);
    }

    // QA-12: reactivating an ordinary user tells the Manager and all Super Admins, like deactivation does.
    public function test_reactivating_an_ordinary_user_notifies_oversight(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $other = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $bystander = $this->userWith(Role::SUPERVISOR);
        $ordinary = $this->userWith(Role::DRIVER);
        $ordinary->forceFill(['is_active' => false])->save();

        $this->as($sa)->patchJson("/api/v1/admin/users/{$ordinary->id}", ['is_active' => true])->assertOk();

        foreach ([$sa, $other, $manager] as $recipient) {
            $events = $recipient->notifications()->get();
            $this->assertSame(['user.reactivated'], $events->pluck('data.event')->all());
            $this->assertSame($ordinary->id, $events->first()->data['targetUserId']);
            $this->assertSame($sa->id, $events->first()->data['actorUserId']);
        }
        $this->assertSame(0, $bystander->notifications()->count());
        $this->assertSame(0, $ordinary->notifications()->count());
    }

    // SEC-T053-07 -----------------------------------------------------------------------------------------------

    public function test_case_variant_email_is_refused(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $existing = User::factory()->create(['email' => 'MixedCase@Example.test']);
        $this->as($sa)->postJson('/api/v1/admin/users', ['name' => 'X', 'username' => 'mixedcase', 'role' => 'dist_admin', 'email' => 'mixedcase@example.test', 'password' => self::NEW_PASS])->assertStatus(422);
        $ordinary = $this->userWith(Role::SUPERVISOR);
        $this->as($sa)->patchJson("/api/v1/admin/users/{$ordinary->id}", ['email' => 'MIXEDCASE@example.test'])->assertStatus(422);
        $this->as($sa)->patchJson("/api/v1/admin/users/{$existing->id}", ['name' => 'Same'])->assertOk(); // own address is not a duplicate
    }

    public function test_database_refuses_case_variant_email(): void
    {
        User::factory()->create(['email' => 'dup@example.test']);
        $this->expectException(QueryException::class);
        User::factory()->create(['email' => 'DUP@example.test']);
    }

    // SEC-T053-08 -----------------------------------------------------------------------------------------------

    // Owner-only on PostgreSQL (S3 security review F2): ci/pg.sh runs it as dms_owner, the rest of the suite as dms_app.
    #[Group('pg-owner')]
    public function test_missing_or_retired_role_row_is_422_not_500(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);

        DB::table('roles')->where('code', 'dist_admin')->update(['retired_at' => now()]);
        $this->roles($sa, $target, ['add' => ['dist_admin']])->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')->assertJsonPath('error.details.0.issue', 'ROLE_UNAVAILABLE');

        $this->suspendHardening(); // roles are not deletable (T-046); a deleted row is simulated for the defensive 422
        DB::table('roles')->where('code', 'dist_admin')->delete();
        $this->roles($sa, $target, ['add' => ['dist_admin']])->assertStatus(422)->assertJsonPath('error.details.0.issue', 'ROLE_UNAVAILABLE');
        $this->assertSame(['supervisor'], $this->codes($target));
        $this->assertSame(0, RoleChangeRequest::count());
    }
}
