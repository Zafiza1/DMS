<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user permissions, username login and the primary Super Admin (APR-0018).
 *
 * - `users.username`: the login name. Back-filled from the e-mail local part (lower case, [a-z0-9._-], numeric suffix
 *   on a clash); unique case-insensitively through `users_username_lower_unique`.
 * - `users.email`: now optional (the admin form no longer asks for it). The `lower(email)` unique index stays; NULLs
 *   never clash.
 * - `users.is_primary_super_admin`: the first Super Admin. At most one row (partial unique index). Back-filled with
 *   the oldest active user holding `super_admin`. That account keeps the Super Admin defaults and nobody can
 *   change its roles, permissions, credentials or active flag through the admin API.
 * - `user_permission_overrides`: per-user deviation from the role defaults (`role_permission`). `grant` adds a code,
 *   `revoke` removes one. Effective permissions = defaults of the active roles + grants - revokes, limited to the
 *   codes of the user's channel (web or field).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 60)->nullable()->after('name');
            $table->boolean('is_primary_super_admin')->default(false);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ALTER COLUMN email DROP NOT NULL');
        } else {
            // The SQLite table rebuild of ->change() cannot re-create an expression index: drop it, rebuild, re-create.
            DB::statement('DROP INDEX IF EXISTS users_email_lower_unique');
            Schema::table('users', fn (Blueprint $table) => $table->string('email')->nullable()->change());
            DB::statement('CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email))');
        }

        $taken = [];
        foreach (DB::table('users')->orderBy('created_at')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = self::baseUsername((string) $user->email);
            $name = $base;
            for ($i = 2; isset($taken[$name]); $i++) {
                $name = $base.$i;
            }
            $taken[$name] = true;
            DB::table('users')->where('id', $user->id)->update(['username' => $name]);
        }

        DB::statement('CREATE UNIQUE INDEX users_username_lower_unique ON users (lower(username))');
        DB::statement('CREATE UNIQUE INDEX users_primary_super_admin_unique ON users (is_primary_super_admin) WHERE is_primary_super_admin');

        $primary = DB::table('users')
            ->join('user_role', 'user_role.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'user_role.role_id')
            ->where('roles.code', 'super_admin')->whereNull('roles.retired_at')->where('users.is_active', true)
            ->orderBy('users.created_at')->orderBy('users.id')
            ->value('users.id');
        if ($primary !== null) {
            DB::table('users')->where('id', $primary)->update(['is_primary_super_admin' => true]);
        }

        Schema::create('user_permission_overrides', function (Blueprint $table) {
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete(); // users are never deleted (AttributionFkTest)
            $table->foreignUuid('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->string('effect', 10);
            $table->foreignUuid('granted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'permission_id']);
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE user_permission_overrides ADD CONSTRAINT user_permission_overrides_effect_check CHECK (effect IN ('grant', 'revoke'))");
            DB::statement('ALTER TABLE user_permission_overrides ADD CONSTRAINT user_permission_overrides_no_self_grant CHECK (granted_by IS NULL OR granted_by <> user_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission_overrides');
        DB::statement('DROP INDEX IF EXISTS users_primary_super_admin_unique');
        DB::statement('DROP INDEX IF EXISTS users_username_lower_unique');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'is_primary_super_admin']);
        });
        // `email` stays nullable: rows created without an e-mail cannot be made NOT NULL again without data loss.
    }

    private static function baseUsername(string $email): string
    {
        $local = mb_strtolower(explode('@', trim($email))[0]);
        $clean = substr(preg_replace('/[^a-z0-9._-]/', '', $local) ?? '', 0, 50);

        return strlen($clean) >= 3 ? $clean : 'user'.$clean;
    }
};
