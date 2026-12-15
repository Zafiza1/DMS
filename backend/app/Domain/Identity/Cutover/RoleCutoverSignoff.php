<?php

namespace App\Domain\Identity\Cutover;

use App\Domain\Identity\Models\RetiredRoles;
use App\Domain\Identity\Models\Role;
use App\Support\OperatorIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Owner-run sign-off of the cutover batch (F2, T-054 review). Creates the `taken` batch (or completes an unsigned one),
 * records the Manager and Super Admin sign-offs and `signed_off_at` in ONE UPDATE, and binds the signed Super Admin list:
 * its SHA-256 (sorted, lower-cased emails) goes into `role_migration_batches.notes` (JSON) and, tamper-evident, into an
 * append-only `migration.role_signoff` audit row. `dms:role-cutover` refuses when the hash of its --super-admins differs
 * from both. No schema change: `notes` is an existing free column.
 */
class RoleCutoverSignoff
{
    /**
     * @param  list<string>  $signedEmails
     * @return array{batch: string, sha256: string, list: list<string>}
     */
    public function run(string $label, string $managerEmail, string $superAdminEmail, array $signedEmails): array
    {
        OwnerCheck::assert();
        $list = SignedList::normalize($signedEmails);
        if ($list === []) {
            throw new CutoverRefused('Refused: the signed Super Admin list is empty.');
        }

        return DB::transaction(function () use ($label, $managerEmail, $superAdminEmail, $list) {
            $pg = DB::getDriverName() === 'pgsql';
            if ($pg) {
                DB::select("select pg_advisory_xact_lock(hashtext('dms:role-cutover'))");
            }
            $codes = fn (string $userId) => DB::table('user_role')->join('roles', 'roles.id', '=', 'user_role.role_id')->where('user_id', $userId)->pluck('roles.code')->all();
            $find = function (string $email) {
                $user = DB::table('users')->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();
                if ($user === null || ! $user->is_active) {
                    throw new CutoverRefused('Refused: a signer or a user on the list does not exist or is inactive (check the emails).');
                }

                return $user;
            };

            $manager = $find($managerEmail);
            $super = $find($superAdminEmail);
            if ($manager->id === $super->id) {
                throw new CutoverRefused('Refused: the two sign-offs must be two different people.');
            }
            if (! in_array(Role::MANAGER, $codes($manager->id), true)) {
                throw new CutoverRefused('Refused: the Manager sign-off is not a Manager.');
            }
            if (! in_array(mb_strtolower($super->email), $list, true)) {
                throw new CutoverRefused('Refused: the Super Admin sign-off must be on the signed list.');
            }
            foreach ($list as $email) {
                $user = $find($email);
                if (array_intersect($codes($user->id), [RetiredRoles::ADMIN, Role::SUPER_ADMIN]) === []) {
                    throw new CutoverRefused("Refused: {$email} on the list does not hold the admin or super_admin role.");
                }
            }

            $batchQuery = DB::table('role_migration_batches')->where('label', $label);
            $batch = ($pg ? $batchQuery->lockForUpdate() : $batchQuery)->first();
            if ($batch !== null && ($batch->status !== 'taken' || $batch->signed_off_at !== null)) {
                throw new CutoverRefused("Refused: batch '{$label}' is already signed off or no longer 'taken'. Use a new label.");
            }
            $now = now();
            if ($batch === null) {
                $id = (string) Str::uuid();
                DB::table('role_migration_batches')->insert(['id' => $id, 'label' => $label, 'taken_at' => $now, 'taken_by' => $super->id, 'status' => 'taken']);
            } else {
                $id = $batch->id;
            }

            $sha = SignedList::hash($list);
            $updated = DB::table('role_migration_batches')->where('id', $id)->where('status', 'taken')->whereNull('signed_off_at')->update([
                'signed_off_by_manager' => $manager->id, 'signed_off_by_super_admin' => $super->id, 'signed_off_at' => $now,
                'notes' => json_encode(['signed_list_sha256' => $sha, 'signed_list_count' => count($list)]),
            ]);
            if ($updated !== 1) {
                throw new CutoverRefused('Refused: the batch changed while signing off.');
            }
            DB::table('audit_logs')->insert([
                'id' => (string) Str::uuid(), 'actor_user_id' => null, 'action' => 'migration.role_signoff', 'entity_type' => 'role_migration_batch', 'entity_id' => $id,
                'before' => null, 'created_at' => $now,
                'after' => json_encode([
                    'batch' => $label, 'signed_list_sha256' => $sha, 'signed_list_count' => count($list),
                    'manager_user_id' => $manager->id, 'super_admin_user_id' => $super->id,
                    'operator' => OperatorIdentity::name(), 'host' => gethostname() ?: 'unknown', 'env' => app()->environment(),
                ]),
            ]);

            return ['batch' => $label, 'sha256' => $sha, 'list' => $list];
        });
    }
}
