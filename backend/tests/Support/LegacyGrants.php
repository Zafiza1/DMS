<?php

namespace Tests\Support;

use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleMigrationBatch;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pre-cutover data: a user that still holds a legacy (retired) role. Migration 021 refuses a NEW grant of a retired
 * role, except restoring a row that a cutover snapshot holds (the 020 rollback). The tests that need such a user
 * (retired roles must hold no permission) therefore record the snapshot row first, as the cutover would have.
 */
final class LegacyGrants
{
    public static function attach(User $user, Role $role): void
    {
        if ($role->retired_at !== null) {
            $batch = RoleMigrationBatch::query()->first() ?? RoleMigrationBatch::factory()->create();
            DB::table('user_role_snapshots')->insertOrIgnore(['batch_id' => $batch->id, 'user_id' => $user->id, 'role_id' => $role->id]);
        }
        $user->roles()->attach($role);
    }

    /** A retired code whose `retired_at` is NULL, as on an unseeded old database (only a rolled-back cutover may clear it). */
    public static function unretire(string $code): void
    {
        RoleMigrationBatch::factory()->create(['status' => 'rolled_back']);
        DB::table('roles')->where('code', $code)->update(['retired_at' => null]);
    }
}
