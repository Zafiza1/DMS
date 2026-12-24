<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use App\Models\User;
use Database\Seeders\DmsSeeder;
use Illuminate\Support\Facades\DB;

/**
 * APR-0018: a user is created with one role and a permission list (role defaults, editable per user); the list
 * applies at once and is audited; the primary Super Admin holds every web permission and is locked.
 */
class UserPermissionTest extends AdminTestCase
{
    private const PASS = 'a-very-long-pass-123';

    private function primary(): User
    {
        $user = $this->userWith(Role::SUPER_ADMIN);
        $user->forceFill(['is_primary_super_admin' => true])->save();

        return $user->fresh();
    }

    private function create(User $actor, array $body)
    {
        return $this->as($actor)->postJson('/api/v1/admin/users', $body + ['name' => 'Budi', 'password' => self::PASS]);
    }

    public function test_create_without_permissions_gets_the_role_defaults_and_no_email(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);

        $res = $this->create($sa, ['username' => 'Budi.Admin', 'role' => Role::DIST_ADMIN])->assertCreated()
            ->assertJsonPath('data.username', 'budi.admin')->assertJsonPath('data.email', null)->assertJsonPath('data.roles', [Role::DIST_ADMIN]);

        $this->assertEqualsCanonicalizing(PermissionCatalogue::matrix()[Role::DIST_ADMIN], $res->json('data.permissions'));
        $this->assertSame(0, DB::table('user_permission_overrides')->count());
    }

    public function test_create_with_a_custom_list_stores_overrides_and_enforces_them(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        // An Admin acting as planner: plan:build added, request:enter removed.
        $wanted = array_values(array_diff([...PermissionCatalogue::matrix()[Role::DIST_ADMIN], 'plan:build'], ['request:enter']));

        $id = $this->create($sa, ['username' => 'planner1', 'role' => Role::DIST_ADMIN, 'permissions' => $wanted])->assertCreated()->json('data.id');
        $user = User::findOrFail($id);

        $this->assertTrue($user->hasPermission('plan:build'));
        $this->assertFalse($user->hasPermission('request:enter'));
        $this->assertEqualsCanonicalizing($wanted, $user->permissionCodes());
        $this->assertSame(['grant', 'revoke'], DB::table('user_permission_overrides')->where('user_id', $id)->orderBy('effect')->pluck('effect')->all());
    }

    public function test_a_field_code_cannot_go_to_a_web_role_nor_a_web_code_to_a_field_role(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);

        $this->create($sa, ['username' => 'adm2', 'role' => Role::DIST_ADMIN, 'permissions' => ['field:checkin']])->assertStatus(422)->assertJsonValidationErrors('permissions');
        $this->create($sa, ['username' => 'drv2', 'role' => Role::DRIVER, 'permissions' => ['plan:view']])->assertStatus(422)->assertJsonValidationErrors('permissions');
        $this->assertFalse(User::whereIn('username', ['adm2', 'drv2'])->exists(), 'refused create leaves no user');
    }

    public function test_username_is_required_unique_and_restricted(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $this->create($sa, ['username' => 'ani', 'role' => Role::HELPER])->assertCreated();

        $this->create($sa, ['username' => 'ANI', 'role' => Role::HELPER])->assertStatus(422)->assertJsonValidationErrors('username');
        $this->create($sa, ['username' => 'a b', 'role' => Role::HELPER])->assertStatus(422)->assertJsonValidationErrors('username');
        $this->create($sa, ['role' => Role::HELPER])->assertStatus(422)->assertJsonValidationErrors('username');
        $this->create($sa, ['username' => 'nobody', 'role' => 'auditor'])->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_permission_change_applies_at_once_and_is_audited(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $wanted = ['request:view', 'plan:view'];

        $this->as($sa)->putJson("/api/v1/admin/users/{$target->id}/permissions", ['permissions' => $wanted])->assertOk()
            ->assertJsonPath('data.permissions', ['plan:view', 'request:view']);

        $fresh = User::findOrFail($target->id);
        $this->assertFalse($fresh->hasPermission('plan:build'));
        $this->assertTrue(AuditLog::where('action', 'user.permissions_changed')->where('entity_id', $target->id)->exists());

        // Back to the role defaults: every override disappears.
        $this->as($sa)->putJson("/api/v1/admin/users/{$target->id}/permissions", ['permissions' => PermissionCatalogue::matrix()[Role::SUPERVISOR]])->assertOk();
        $this->assertSame(0, DB::table('user_permission_overrides')->where('user_id', $target->id)->count());
    }

    public function test_permission_change_needs_admin_roles_and_never_on_oneself(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $manager = $this->userWith(Role::MANAGER);
        $target = $this->userWith(Role::DIST_ADMIN);

        $this->as($manager)->putJson("/api/v1/admin/users/{$target->id}/permissions", ['permissions' => []])->assertForbidden();
        $this->as($sa)->putJson("/api/v1/admin/users/{$sa->id}/permissions", ['permissions' => []])->assertForbidden()->assertJsonPath('error.code', 'SOD_OWN_ROLE');
    }

    public function test_primary_super_admin_holds_every_web_permission_and_is_locked(): void
    {
        $primary = $this->primary();
        $other = $this->userWith(Role::SUPER_ADMIN);

        $this->assertEqualsCanonicalizing(array_values(array_diff(PermissionCatalogue::forChannel('web'), ['request:needs-approval', 'readiness:needs-approval'])), $primary->permissionCodes(), 'a restriction is not a right: Super Admin never needs approval');
        $this->assertFalse($primary->hasPermission('field:checkin'), 'field codes stay with Driver and Helper');

        $this->as($other)->putJson("/api/v1/admin/users/{$primary->id}/permissions", ['permissions' => []])->assertForbidden()->assertJsonPath('error.code', 'PRIMARY_SUPER_ADMIN_LOCKED');
        $this->as($other)->patchJson("/api/v1/admin/users/{$primary->id}", ['is_active' => false])->assertForbidden()->assertJsonPath('error.code', 'PRIMARY_SUPER_ADMIN_LOCKED');
        $this->as($other)->patchJson("/api/v1/admin/users/{$primary->id}", ['password' => 'another-long-pass-77'])->assertForbidden();
        $this->as($other)->postJson("/api/v1/admin/users/{$primary->id}/roles", ['remove' => ['super_admin'], 'reason' => 'Coba cabut'])->assertForbidden()->assertJsonPath('error.code', 'PRIMARY_SUPER_ADMIN_LOCKED');
        $this->as($other)->patchJson("/api/v1/admin/users/{$primary->id}", ['name' => 'Nama Baru'])->assertOk();

        $this->assertTrue($primary->fresh()->is_active);
        $this->assertSame(['super_admin'], $this->codes($primary));
    }

    public function test_a_confirmed_role_change_resets_the_overrides(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::DIST_ADMIN);
        $this->as($sa)->putJson("/api/v1/admin/users/{$target->id}/permissions", ['permissions' => ['request:view']])->assertOk();

        $this->as($sa)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['supervisor'], 'remove' => ['dist_admin'], 'reason' => 'Pindah tugas'])->assertOk();

        $this->assertSame(0, DB::table('user_permission_overrides')->where('user_id', $target->id)->count());
        $this->assertEqualsCanonicalizing(PermissionCatalogue::matrix()[Role::SUPERVISOR], User::findOrFail($target->id)->permissionCodes());
    }

    public function test_without_four_eyes_privileged_changes_apply_at_once_and_notify_oversight(): void
    {
        $sa = $this->userWith(Role::SUPER_ADMIN);
        $target = $this->userWith(Role::SUPERVISOR);
        $manager = $this->userWith(Role::MANAGER);

        $this->as($sa)->postJson("/api/v1/admin/users/{$target->id}/roles", ['add' => ['manager'], 'reason' => 'Promosi kepala'])->assertOk()->assertJsonPath('status', 'applied');
        $this->assertSame(['manager', 'supervisor'], $this->codes($target));
        $this->assertTrue(DB::table('notifications')->where('notifiable_id', $manager->id)->where('data', 'like', '%role.change_applied%')->exists());

        $this->as($sa)->patchJson("/api/v1/admin/users/{$manager->id}", ['is_active' => false])->assertOk();
        $this->assertFalse(User::findOrFail($manager->id)->is_active);
        $this->assertSame(0, DB::table('role_change_requests')->where('status', 'pending')->count());
    }

    public function test_login_by_username_and_legacy_email(): void
    {
        $user = $this->userWith(Role::DIST_ADMIN);
        $user->forceFill(['username' => 'siti', 'email' => 'siti@example.test', 'password' => self::PASS])->save();

        $this->postJson('/api/v1/auth/login', ['username' => 'SITI', 'password' => self::PASS])->assertOk()
            ->assertJsonPath('user.username', 'siti')->assertJsonPath('user.permissions', collect(PermissionCatalogue::matrix()[Role::DIST_ADMIN])->sort()->values()->all());
        $this->postJson('/api/v1/auth/login', ['email' => 'siti@example.test', 'password' => self::PASS])->assertOk();
        $this->postJson('/api/v1/auth/login', ['username' => 'siti', 'password' => 'wrong-pass-123456'])->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_seeder_creates_the_primary_super_admin_once(): void
    {
        $this->seed(DmsSeeder::class);
        $this->seed(DmsSeeder::class);

        $primary = User::where('is_primary_super_admin', true)->sole();
        $this->assertSame('superadmin', $primary->username);
        $this->assertTrue($primary->hasRole(Role::SUPER_ADMIN));
    }
}
