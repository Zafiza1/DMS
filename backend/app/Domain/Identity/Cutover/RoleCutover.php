<?php

namespace App\Domain\Identity\Cutover;

use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Support\OperatorIdentity;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The role cutover, migration 020 (CR-0001 section 3b, DATABASE-SCHEMA 13.3, SECURITY-PLAN ST-70..72).
 *
 * Seven steps in ONE database transaction, inside maintenance mode (`php artisan down` first, `up` after the commit,
 * both by the operator). Any failure, or any failed post-check, rolls everything back: no half-applied roles.
 *   1 snapshot (users' roles, `is_active`, every `role_permission` row)  2 delete all tokens and sessions
 *   3 role rows (new roles, retired codes with `retired_at`)  4 map users (RoleMapping)
 *   5 strip permissions of `admin` and the retired roles, then RbacSeeder attaches permissions to the new roles
 *   6 deactivate users left with no role  7 batch `applied` (same UPDATE as `applied_at`, CHECK enforced).
 * Post-checks run before step 7 (ST-71): no token, `admin` holds no permission, at least two active Super Admins and Managers.
 *
 * Preconditions (nothing is touched when one fails): maintenance mode; batch exists, status `taken`, both sign-offs set,
 * by two different active users (product-owner question, safe default: distinct); the signed Super Admin list names
 * only active users who hold `admin` or `super_admin` today; at least two active Managers and two active Super Admins.
 */
class RoleCutover
{
    public const DEFAULT_BATCH = 'cr-0001-cutover';

    private const NEW_ROLE_NAMES = [
        Role::SUPER_ADMIN => 'Super Admin',
        Role::SUPERVISOR => 'Supervisor',
        Role::DIST_ADMIN => 'Admin Distribusi',
        Role::HELPER => 'Helper',
    ];

    /** Called with the step number after that step's work, inside the transaction. Tests throw from it to inject a failure. */
    public ?Closure $stepHook = null;

    /** Rows per insert/update statement (bind-limit safe on SQLite). */
    public int $chunkSize = 200;

    /**
     * @param  list<string>  $signedSuperAdminEmails  the signed list: users who become `super_admin`, user by user
     * @return array<string, mixed> the report (counts and the per-user table; names and emails are for the operator console only)
     */
    public function run(string $batchLabel, array $signedSuperAdminEmails, bool $forced = false): array
    {
        if (! app()->isDownForMaintenance()) {
            throw new CutoverRefused('Refused: the application is not in maintenance mode, so users could log in or edit roles while the cutover runs. Runbook: php artisan down, dms:role-cutover, php artisan up.');
        }

        OwnerCheck::assert();

        return DB::transaction(function () use ($batchLabel, $signedSuperAdminEmails, $forced) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select("select pg_advisory_xact_lock(hashtext('dms:role-cutover'))"); // two runs (or a run and a rollback) never overlap
            }
            $batchQuery = DB::table('role_migration_batches')->where('label', $batchLabel);
            $batch = ($pg ? $batchQuery->lockForUpdate() : $batchQuery)->first();

            $plan = $this->preconditions($batch, $batchLabel, $signedSuperAdminEmails);
            $now = now();
            $report = ['batch' => $batchLabel, 'steps' => []];

            // 1 snapshot
            $this->snapshot($batch->id, $plan['users'], $plan['oldCodes']);
            $report['snapshot'] = ['users' => count($plan['users']), 'user_roles' => array_sum(array_map('count', $plan['oldCodes']))];
            $this->step(1);

            // 2 revoke every token and session
            $report['tokens_deleted'] = DB::table('personal_access_tokens')->delete();
            $report['sessions_deleted'] = Schema::hasTable('sessions') ? DB::table('sessions')->delete() : 0;
            $report['reset_tokens_deleted'] = Schema::hasTable('password_reset_tokens') ? DB::table('password_reset_tokens')->delete() : 0; // a reset link issued before the cutover must not survive it
            $this->step(2);

            // 3 role rows
            $roleIds = $this->ensureRoles($now);
            $this->step(3);

            // 4 map users
            [$changes, $grants] = $this->mapUsers($plan, $roleIds, $batch, $now);
            $report['users'] = $changes;
            $report['grants'] = $grants;
            $report['multi_role_users'] = array_values(array_map(fn ($c) => $c['id'], array_filter($changes, fn ($c) => count($c['old']) > 1)));
            $this->step(4);

            // 5 strip permissions of the retired roles (the snapshot holds them), then the seeder attaches the new matrix
            $retiredIds = array_values(array_intersect_key($roleIds, array_flip(RetiredRoles::CODES)));
            $report['permissions_stripped'] = DB::table('role_permission')->whereIn('role_id', $retiredIds)->delete();
            (new RbacSeeder)->run();
            $this->step(5);

            // 6 deactivate users left with no role
            $deactivate = array_values(array_map(fn ($c) => $c['id'], array_filter($changes, fn ($c) => $c['deactivated'])));
            foreach (array_chunk($deactivate, $this->chunkSize) as $ids) {
                DB::table('users')->whereIn('id', $ids)->where('is_active', true)->update(['is_active' => false]);
            }
            $report['deactivated'] = $deactivate;
            $this->step(6);

            $this->postChecks($roleIds);
            if (! app()->isDownForMaintenance()) { // `php artisan up` (or a bypass) during the run: do not commit into a live system
                throw new CutoverRefused('Refused: maintenance mode was lifted while the cutover ran; nothing was applied.');
            }

            // 7 batch applied; applied_at and the two sign-offs (already set) are in the same UPDATE, so the CHECK holds
            $applied = DB::table('role_migration_batches')->where('id', $batch->id)->where('status', 'taken')
                ->update(['status' => 'applied', 'applied_at' => $now]);
            if ($applied !== 1) {
                throw new RuntimeException('The batch changed while the cutover ran; nothing was applied.');
            }
            $this->step(7);

            $this->audit($plan, $batch, $report, $forced, $now);
            $report['applied_at'] = $now->toDateTimeString();

            return $report;
        });
    }

    private function step(int $n): void
    {
        if ($this->stepHook !== null) {
            ($this->stepHook)($n);
        }
    }

    /**
     * @return array{users: array<string, object>, oldCodes: array<string, list<string>>, signedIds: list<string>, signedEmails: list<string>, granters: list<string>, executor: ?string}
     */
    private function preconditions(?object $batch, string $label, array $signedEmails): array
    {
        if ($batch === null) {
            throw new CutoverRefused("Refused: batch '{$label}' does not exist. It must be created and signed off before the cutover.");
        }
        if ($batch->status === 'applied') {
            throw new CutoverRefused("Refused: batch '{$label}' is already applied (no second run). Use --rollback first, then a new batch.");
        }
        if ($batch->status !== 'taken') {
            throw new CutoverRefused("Refused: batch '{$label}' has status {$batch->status}; only a 'taken' batch can be applied (a rolled back batch needs a new batch).");
        }
        if ($batch->signed_off_by_manager === null || $batch->signed_off_by_super_admin === null || $batch->signed_off_at === null) {
            throw new CutoverRefused('Refused: the batch needs both sign-offs (Manager and Super Admin) before it can be applied.');
        }
        if ($batch->signed_off_by_manager === $batch->signed_off_by_super_admin) {
            throw new CutoverRefused('Refused: the two sign-offs must be two different people.');
        }

        $users = DB::table('users')->get(['id', 'name', 'email', 'is_active'])->keyBy('id')->all();
        $oldCodes = [];
        foreach (DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->get(['user_role.user_id', 'roles.code']) as $row) {
            $oldCodes[$row->user_id][] = $row->code;
        }
        $holds = fn (string $id, array $codes) => count(array_intersect($oldCodes[$id] ?? [], $codes)) > 0;
        $active = fn (string $id) => isset($users[$id]) && (bool) $users[$id]->is_active;

        $emails = array_values(array_unique(array_map(fn ($e) => mb_strtolower(trim($e)), array_filter($signedEmails, fn ($e) => trim($e) !== ''))));
        if ($emails === []) {
            throw new CutoverRefused('Refused: the signed Super Admin list is empty (--super-admins=email,email).');
        }
        $byEmail = [];
        foreach ($users as $u) {
            $byEmail[mb_strtolower($u->email)] = $u->id;
        }
        $signedIds = [];
        foreach ($emails as $email) {
            $id = $byEmail[$email] ?? null;
            if ($id === null) {
                throw new CutoverRefused('Refused: a user on the signed Super Admin list does not exist (check the spelling of the emails).');
            }
            if (! $active($id) || ! $holds($id, [RetiredRoles::ADMIN, Role::SUPER_ADMIN])) {
                throw new CutoverRefused("Refused: {$email} is on the signed list but is inactive or does not hold the admin or super_admin role today.");
            }
            $signedIds[] = $id;
        }

        if (app()->environment('production')) {
            $demo = array_filter($users, fn ($u) => (bool) $u->is_active && str_ends_with(mb_strtolower($u->email), '@dms.local'));
            if ($demo !== []) {
                throw new CutoverRefused('Refused: '.count($demo).' active demo account(s) (@dms.local) exist in production. Deactivate or delete them first (SECURITY-PLAN T-71).');
            }
        }

        $signoffManager = $batch->signed_off_by_manager;
        $signoffSuper = $batch->signed_off_by_super_admin;
        if (! $active($signoffManager) || ! $holds($signoffManager, [Role::MANAGER])) {
            throw new CutoverRefused('Refused: the Manager sign-off is not an active Manager.');
        }
        if (! $active($signoffSuper) || ! in_array($signoffSuper, $signedIds, true)) {
            throw new CutoverRefused('Refused: the Super Admin sign-off must be an active user on the signed Super Admin list.');
        }

        $managers = count(array_filter(array_keys($users), fn ($id) => $active($id) && $holds($id, [Role::MANAGER])));
        $superAdmins = count(array_unique(array_merge($signedIds, array_filter(array_keys($users), fn ($id) => $active($id) && $holds($id, [Role::SUPER_ADMIN])))));
        if ($managers < 2 || $superAdmins < 2) {
            throw new CutoverRefused("Refused: go-live needs at least two active Managers and two active Super Admins (found {$managers} and {$superAdmins}).");
        }

        $this->assertSignedListHash($batch, $emails); // last: the other refusals name their own cause first

        return [
            'users' => $users, 'oldCodes' => $oldCodes, 'signedIds' => $signedIds, 'signedEmails' => $emails,
            'granters' => array_values(array_filter([$batch->taken_by, $signoffSuper, $signoffManager])),
            'executor' => $batch->taken_by ?? $signoffSuper,
        ];
    }

    /** F2: the list given now must be the list that was signed (hash in `notes` and in the append-only sign-off audit row). */
    private function assertSignedListHash(object $batch, array $emails): void
    {
        $hash = SignedList::hash($emails);
        $notes = json_decode((string) $batch->notes, true);
        $audit = DB::table('audit_logs')->where('action', 'migration.role_signoff')->where('entity_id', $batch->id)->orderByDesc('created_at')->value('after');
        $audited = is_string($audit) ? (json_decode($audit, true)['signed_list_sha256'] ?? null) : null;
        if (! is_array($notes) || ($notes['signed_list_sha256'] ?? null) === null || $audited === null) {
            throw new CutoverRefused('Refused: the batch has no signed list hash. Run dms:role-cutover-signoff first.');
        }
        if (! hash_equals($notes['signed_list_sha256'], $hash) || ! hash_equals($audited, $hash)) {
            throw new CutoverRefused('Refused: the --super-admins list differs from the list that was signed (SHA-256 mismatch).');
        }
    }

    /** @param  array<string, object>  $users  @param  array<string, list<string>>  $oldCodes */
    private function snapshot(string $batchId, array $users, array $oldCodes): void
    {
        $roleCodeToId = DB::table('roles')->pluck('id', 'code')->all();
        $roles = [];
        foreach ($oldCodes as $userId => $codes) {
            foreach (array_unique($codes) as $code) {
                $roles[] = ['batch_id' => $batchId, 'user_id' => $userId, 'role_id' => $roleCodeToId[$code]];
            }
        }
        foreach (array_chunk($roles, $this->chunkSize) as $chunk) {
            DB::table('user_role_snapshots')->insert($chunk);
        }
        $statuses = array_map(fn ($u) => ['batch_id' => $batchId, 'user_id' => $u->id, 'was_active' => (bool) $u->is_active], array_values($users));
        foreach (array_chunk($statuses, $this->chunkSize) as $chunk) {
            DB::table('user_status_snapshots')->insert($chunk);
        }
        // Every role's permissions, not only the roles that lose them: the seeder also rewrites manager and driver.
        $permissions = DB::table('role_permission')->get(['role_id', 'permission_id'])
            ->map(fn ($r) => ['batch_id' => $batchId, 'role_id' => $r->role_id, 'permission_id' => $r->permission_id])->all();
        foreach (array_chunk($permissions, $this->chunkSize) as $chunk) {
            DB::table('role_permission_snapshots')->insert($chunk);
        }
    }

    /** @return array<string, string> role code => id */
    private function ensureRoles($now): array
    {
        foreach (self::NEW_ROLE_NAMES as $code => $name) {
            Role::firstOrCreate(['code' => $code], ['name' => $name, 'channel' => in_array($code, Role::FIELD, true) ? 'field' : 'web']);
        }
        foreach (RetiredRoles::CODES as $code) {
            $role = Role::firstOrNew(['code' => $code]);
            $role->name ??= ucfirst(str_replace('_', ' ', $code));
            $role->channel = 'none';
            $role->retired_at ??= $now;
            $role->save();
        }

        return DB::table('roles')->pluck('id', 'code')->all();
    }

    /**
     * @param  array<string, string>  $roleIds
     * @return array{0: list<array<string, mixed>>, 1: int} the per-user changes and the number of grants
     */
    private function mapUsers(array $plan, array $roleIds, object $batch, $now): array
    {
        $changes = [];
        $grantRows = [];
        $removals = []; // role id => [user ids]
        $auditRows = [];
        foreach ($plan['users'] as $id => $user) {
            $old = array_values(array_unique($plan['oldCodes'][$id] ?? []));
            sort($old);
            $new = RoleMapping::map($old, in_array($id, $plan['signedIds'], true));
            $deactivate = (bool) $user->is_active && $new === [];
            if ($old === $new && ! $deactivate) {
                continue;
            }
            foreach (array_diff($old, $new) as $code) {
                $removals[$roleIds[$code]][] = $id;
            }
            foreach (array_diff($new, $old) as $code) {
                $by = collect($plan['granters'])->first(fn ($g) => $g !== $id);
                $grantRows[] = ['user_id' => $id, 'role_id' => $roleIds[$code], 'granted_at' => $now, 'granted_by' => $by];
            }
            $changes[] = ['id' => $id, 'name' => $user->name, 'email' => $user->email, 'old' => $old, 'new' => $new, 'deactivated' => $deactivate];
            $auditRows[] = [
                'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'migration.role_mapped',
                'entity_type' => 'user', 'entity_id' => $id,
                'before' => json_encode(['roles' => $old]), 'after' => json_encode(['roles' => $new, 'deactivated' => $deactivate, 'batch' => $batch->label]),
                'created_at' => $now,
            ];
        }

        foreach ($removals as $roleId => $userIds) {
            foreach (array_chunk($userIds, $this->chunkSize) as $ids) {
                DB::table('user_role')->where('role_id', $roleId)->whereIn('user_id', $ids)->delete();
            }
        }
        foreach (array_chunk($grantRows, $this->chunkSize) as $chunk) {
            DB::table('user_role')->insert($chunk);
        }
        foreach (array_chunk($auditRows, $this->chunkSize) as $chunk) {
            DB::table('audit_logs')->insert($chunk);
        }

        return [$changes, count($grantRows)];
    }

    /** ST-71: nobody keeps an old token, `admin` holds nothing, the go-live counts hold after the mapping. */
    private function postChecks(array $roleIds): void
    {
        $adminId = DB::table('roles')->where('code', RetiredRoles::ADMIN)->value('id');
        $problems = [];
        if (DB::table('personal_access_tokens')->exists()) {
            $problems[] = 'a token exists';
        }
        if (Schema::hasTable('sessions') && DB::table('sessions')->exists()) {
            $problems[] = 'a session exists';
        }
        foreach (Role::ACTIVE as $code) { // the seeder step ran: every new role holds permissions (F1)
            if (! DB::table('role_permission')->where('role_id', $roleIds[$code] ?? null)->exists()) {
                $problems[] = "role {$code} holds no permission (the seeder step did not run)";
            }
        }
        if ($adminId !== null && DB::table('role_permission')->where('role_id', $adminId)->exists()) {
            $problems[] = 'the admin role still holds permissions';
        }
        foreach ([Role::SUPER_ADMIN, Role::MANAGER] as $code) {
            $count = DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->join('users', 'users.id', '=', 'user_role.user_id')
                ->where('roles.code', $code)->where('users.is_active', true)->count();
            if ($count < 2) {
                $problems[] = "fewer than two active {$code} users ({$count})";
            }
        }
        if ($problems !== []) {
            throw new CutoverRefused('Post-check failed, nothing was applied: '.implode('; ', $problems).'.');
        }
    }

    private function audit(array $plan, object $batch, array $report, bool $forced, $now): void
    {
        $base = ['actor_user_id' => null, 'entity_type' => 'role_migration_batch', 'entity_id' => $batch->id, 'before' => null, 'created_at' => $now];
        $rows = [
            ['action' => 'migration.tokens_revoked', 'after' => ['tokens' => $report['tokens_deleted'], 'sessions' => $report['sessions_deleted']]],
            ['action' => 'migration.users_deactivated', 'after' => ['count' => count($report['deactivated']), 'user_ids' => $report['deactivated']]],
            ['action' => 'migration.role_cutover', 'after' => [
                'batch' => $batch->label, 'users_changed' => count($report['users']), 'grants' => $report['grants'],
                'permissions_stripped' => $report['permissions_stripped'], 'super_admin_user_ids' => $plan['signedIds'],
                'batch_owner_user_id' => $batch->taken_by, 'signed_list_sha256' => SignedList::hash($plan['signedEmails']),
                'operator' => OperatorIdentity::name(), 'host' => gethostname() ?: 'unknown', 'forced' => $forced, 'env' => app()->environment(),
                'db_user' => DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null,
            ]],
        ];
        foreach ($rows as $row) {
            DB::table('audit_logs')->insert($base + ['id' => (string) Str::uuid(), 'action' => $row['action'], 'after' => json_encode($row['after'])]);
        }
    }
}
