<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Roles, permission catalogue and the role to permission matrix (SECURITY-PLAN §5.1, §5.2; T-049).
 *
 * Idempotent: running it twice changes nothing. It never reuses a retired code, never rewrites an existing
 * `retired_at` of a retired role (an active role's `retired_at` is reset to null), leaves retired roles with no permission, and removes permission rows that are not in the
 * catalogue (the Sprint 1 and 2 codes). It does not touch `user_role`: moving users off retired roles is
 * the 020 cutover (T-054).
 */
class RbacSeeder extends Seeder
{
    private const NAMES = [
        Role::SUPER_ADMIN => 'Super Admin',
        Role::MANAGER => 'Distribution Manager',
        Role::SUPERVISOR => 'Supervisor',
        Role::DIST_ADMIN => 'Admin Distribusi',
        Role::DRIVER => 'Driver',
        Role::HELPER => 'Helper',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $roles = [];
            foreach (self::NAMES as $code => $name) {
                $role = Role::firstOrNew(['code' => $code]);
                $role->name = $name;
                $role->channel = in_array($code, Role::FIELD, true) ? 'field' : 'web';
                $role->retired_at = null;
                $role->save();
                $roles[$code] = $role;
            }

            // Every role outside the six active ones holds nothing: the retired seven, and any unknown code.
            foreach (Role::whereNotIn('code', Role::ACTIVE)->get() as $other) {
                $other->permissions()->sync([]);
            }

            foreach (RetiredRoles::CODES as $code) {
                $role = Role::firstOrNew(['code' => $code]);
                $role->name ??= ucfirst(str_replace('_', ' ', $code));
                $role->channel = 'none';
                $role->retired_at ??= now();
                $role->save();
                $role->permissions()->sync([]);
            }

            $permissions = [];
            foreach (PermissionCatalogue::PERMISSIONS as $code => [$meaning]) {
                $permission = Permission::firstOrNew(['code' => $code]);
                $permission->description = $meaning;
                $permission->save();
                $permissions[$code] = $permission->id;
            }

            foreach (PermissionCatalogue::matrix() as $roleCode => $codes) {
                $roles[$roleCode]->permissions()->sync(array_map(fn ($code) => $permissions[$code], $codes));
            }

            // Codes outside the catalogue (Sprint 1 and 2 names) hold no grant any more and are removed,
            // except a permission a cutover snapshot still references (FK RESTRICT): that row stays, ungranted.
            $outside = Permission::whereNotIn('code', PermissionCatalogue::codes())->pluck('id');
            // Nothing to remove: issue no DELETE at all, so a run that changes nothing needs no write privilege on the
            // role tables (dms_app has SELECT only there; the PostgreSQL suite seeds them once as dms_owner, ci/pg.sh).
            if ($outside->isNotEmpty()) {
                DB::table('role_permission')->whereIn('permission_id', $outside)->delete();
                Permission::whereIn('id', $outside)
                    ->whereNotIn('id', DB::table('role_permission_snapshots')->select('permission_id'))
                    ->delete();
            }
        });
    }
}
