<?php

namespace App\Domain\Identity\Cutover;

use App\Domain\Identity\Models\RetiredRoles;
use App\Models\User;
use App\Support\OperatorIdentity;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Rollback of the role cutover (`dms:role-cutover --rollback`; DATABASE-SCHEMA 13.3, SECURITY-PLAN ST-73).
 *
 * One transaction inside maintenance mode, refused unless the batch is `applied`:
 *   (a) delete every `user_role` grant of super_admin, dist_admin, supervisor and helper (all grants made since the cutover)
 *   (b) restore the snapshot: the users of the snapshot get exactly their old `user_role` rows and `is_active`
 *   (c) restore `role_permission` from the snapshot (every role) and clear `retired_at` on the retired roles
 *   (d) delete all tokens and sessions again
 *   (e) cancel pending role change requests
 *   (f) users created after the cutover (no snapshot row): no role, no token, `is_active = false`; never deleted, listed in the report
 * The batch is set to `rolled_back` first: the roles trigger only lets `retired_at` be cleared while a batch is `rolled_back`.
 * Snapshots and the batch row are never deleted (append-only). The new role rows stay (empty), a re-run needs a new batch.
 */
class RoleCutoverRollback
{
    /** Called with the step number 1..6 (a..f) after that step's work, inside the transaction. Tests throw from it. */
    public ?Closure $stepHook = null;

    public int $chunkSize = 200;

    /** @return array<string, mixed> */
    public function run(string $batchLabel, string $reason, bool $forced = false): array
    {
        if (! app()->isDownForMaintenance()) {
            throw new CutoverRefused('Refused: the application is not in maintenance mode, so users could log in while the rollback runs. Runbook: php artisan down, dms:role-cutover --rollback, php artisan up.');
        }
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500 || preg_match('/[\x00-\x1F\x7F]/', $reason)) {
            throw new CutoverRefused('Refused: --reason is required (at most 500 characters, no control characters); it is recorded in the audit log.');
        }

        OwnerCheck::assert();

        return DB::transaction(function () use ($batchLabel, $reason, $forced) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select("select pg_advisory_xact_lock(hashtext('dms:role-cutover'))");
            }
            $batchQuery = DB::table('role_migration_batches')->where('label', $batchLabel);
            $batch = ($pg ? $batchQuery->lockForUpdate() : $batchQuery)->first();
            if ($batch === null) {
                throw new CutoverRefused("Refused: batch '{$batchLabel}' does not exist.");
            }
            if ($batch->status !== 'applied') {
                throw new CutoverRefused("Refused: batch '{$batchLabel}' has status {$batch->status}; only an applied batch can be rolled back.");
            }
            $now = now();
            $report = [];

            DB::table('role_migration_batches')->where('id', $batch->id)->where('status', 'applied')->update(['status' => 'rolled_back']);

            // (a) every grant made since the cutover
            $grantedIds = DB::table('roles')->whereIn('code', RoleMapping::GRANTED)->pluck('id')->all();
            $report['grants_removed'] = DB::table('user_role')->whereIn('role_id', $grantedIds)->delete();
            $this->step(1);

            // (b) the snapshot users get their old rows and status back
            $snapshotUsers = DB::table('user_role_snapshots')->where('batch_id', $batch->id)->pluck('user_id')
                ->merge(DB::table('user_status_snapshots')->where('batch_id', $batch->id)->pluck('user_id'))->unique()->values()->all();
            $snapshotPairs = DB::table('user_role_snapshots')->where('batch_id', $batch->id)->get(['user_id', 'role_id'])->map(fn ($r) => $r->user_id.'|'.$r->role_id)->flip()->all();
            $losing = 0; // restored rows that carried grant metadata, which the snapshot does not hold (F6)
            foreach (array_chunk($snapshotUsers, $this->chunkSize) as $ids) {
                foreach (DB::table('user_role')->whereIn('user_id', $ids)->where(fn ($q) => $q->whereNotNull('granted_at')->orWhereNotNull('granted_by')->orWhereNotNull('role_change_request_id'))->get(['user_id', 'role_id']) as $r) {
                    $losing += isset($snapshotPairs[$r->user_id.'|'.$r->role_id]) ? 1 : 0;
                }
                DB::table('user_role')->whereIn('user_id', $ids)->delete();
            }
            $report['restored_rows_losing_grant_metadata'] = $losing;
            $rows = DB::table('user_role_snapshots')->where('batch_id', $batch->id)->get(['user_id', 'role_id'])
                ->map(fn ($r) => ['user_id' => $r->user_id, 'role_id' => $r->role_id])->all();
            foreach (array_chunk($rows, $this->chunkSize) as $chunk) {
                DB::table('user_role')->insert($chunk);
            }
            $report['roles_restored'] = count($rows);
            $report['users_restored'] = count($snapshotUsers);
            // Reactivate only users the CUTOVER deactivated. A user active at the snapshot who is inactive now and was not
            // deactivated by the cutover is a leaver (deactivated since): kept inactive and listed, never silently reactivated (F6).
            $byCutover = json_decode((string) DB::table('audit_logs')->where('action', 'migration.users_deactivated')->where('entity_id', $batch->id)->orderByDesc('created_at')->value('after'), true)['user_ids'] ?? [];
            $report['reactivated'] = [];
            $report['leavers_kept_inactive'] = [];
            foreach (DB::table('user_status_snapshots')->where('batch_id', $batch->id)->join('users', 'users.id', '=', 'user_status_snapshots.user_id')->get(['users.id', 'user_status_snapshots.was_active', 'users.is_active']) as $u) {
                $wasActive = (bool) $u->was_active;
                $active = (bool) $u->is_active;
                if ($wasActive && ! $active) {
                    if (in_array($u->id, $byCutover, true)) {
                        $report['reactivated'][] = $u->id;
                    } else {
                        $report['leavers_kept_inactive'][] = $u->id;
                    }
                }
            }
            $inactiveIds = array_merge($report['leavers_kept_inactive'], DB::table('user_status_snapshots')->where('batch_id', $batch->id)->where('was_active', false)->pluck('user_id')->all());
            $activateIds = array_values(array_diff(DB::table('user_status_snapshots')->where('batch_id', $batch->id)->where('was_active', true)->pluck('user_id')->all(), $inactiveIds));
            foreach (array_chunk($activateIds, $this->chunkSize) as $chunk) {
                DB::table('users')->whereIn('id', $chunk)->update(['is_active' => true]);
            }
            foreach (array_chunk(array_values(array_unique($inactiveIds)), $this->chunkSize) as $chunk) {
                DB::table('users')->whereIn('id', $chunk)->update(['is_active' => false]);
            }
            $this->step(2);

            // (c) permissions as snapshotted, retired roles active again for the old code
            DB::table('role_permission')->delete();
            $permissions = DB::table('role_permission_snapshots')->where('batch_id', $batch->id)->get(['role_id', 'permission_id'])
                ->map(fn ($r) => ['role_id' => $r->role_id, 'permission_id' => $r->permission_id])->all();
            foreach (array_chunk($permissions, $this->chunkSize) as $chunk) {
                DB::table('role_permission')->insert($chunk);
            }
            $report['permissions_restored'] = count($permissions);
            DB::table('roles')->whereIn('code', RetiredRoles::CODES)->update(['retired_at' => null, 'channel' => 'web']);
            $this->step(3);

            // (d) tokens and sessions
            $report['tokens_deleted'] = DB::table('personal_access_tokens')->delete();
            $report['sessions_deleted'] = Schema::hasTable('sessions') ? DB::table('sessions')->delete() : 0;
            $this->step(4);

            // (e) pending role changes would apply onto the old model
            $report['requests_cancelled'] = DB::table('role_change_requests')->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => $now]);
            $this->step(5);

            // (f) users created after the cutover (no snapshot row): no role, no token, inactive
            $post = DB::table('users')->whereNotIn('id', DB::table('user_status_snapshots')->where('batch_id', $batch->id)->select('user_id'))
                ->get(['id', 'name', 'email', 'is_active']);
            $postIds = $post->pluck('id')->all();
            foreach (array_chunk($postIds, $this->chunkSize) as $ids) {
                DB::table('user_role')->whereIn('user_id', $ids)->delete();
                DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())->whereIn('tokenable_id', $ids)->delete();
                DB::table('users')->whereIn('id', $ids)->update(['is_active' => false]);
            }
            $report['post_cutover_users'] = $post->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email])->all();
            $this->step(6);

            $this->audit($batch, $report, $reason, $forced, $now);
            $report['batch'] = $batchLabel;

            return $report;
        });
    }

    private function step(int $n): void
    {
        if ($this->stepHook !== null) {
            ($this->stepHook)($n);
        }
    }

    private function audit(object $batch, array $report, string $reason, bool $forced, $now): void
    {
        $base = ['entity_type' => 'role_migration_batch', 'entity_id' => $batch->id, 'before' => null, 'actor_user_id' => null, 'created_at' => $now];
        $post = array_map(fn ($u) => $u['id'], $report['post_cutover_users']);
        $rows = [
            ['migration.rollback.grants_removed', ['count' => $report['grants_removed']]],
            ['migration.rollback.snapshot_restored', [
                'users' => $report['users_restored'], 'user_roles' => $report['roles_restored'], 'reactivated_user_ids' => $report['reactivated'],
                'leavers_kept_inactive_user_ids' => $report['leavers_kept_inactive'], 'rows_losing_grant_metadata' => $report['restored_rows_losing_grant_metadata'],
            ]],
            ['migration.rollback.permissions_restored', ['count' => $report['permissions_restored']]],
            ['migration.rollback.tokens_revoked', ['tokens' => $report['tokens_deleted'], 'sessions' => $report['sessions_deleted']]],
            ['migration.rollback.requests_cancelled', ['count' => $report['requests_cancelled']]],
            ['migration.rollback.post_cutover_users', ['count' => count($post), 'user_ids' => $post]],
            ['migration.rollback', [
                'batch' => $batch->label, 'reason' => $reason, 'operator' => OperatorIdentity::name(), 'host' => gethostname() ?: 'unknown',
                'forced' => $forced, 'env' => app()->environment(),
                'db_user' => DB::getDriverName() === 'pgsql' ? DB::selectOne('select current_user as u')->u : null,
            ]],
        ];
        foreach ($rows as [$action, $after]) {
            DB::table('audit_logs')->insert($base + ['id' => (string) Str::uuid(), 'action' => $action, 'after' => json_encode($after)]);
        }
    }
}
