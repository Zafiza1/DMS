<?php

namespace App\Domain\Identity\Admin\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Admin\Exceptions\AdminProblem;
use App\Domain\Identity\Auth\TokenRevoker;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Users (API-SPEC 5.9, SECURITY-PLAN 4.5): list, create, update. Roles are never changed here.
 *
 * SOD-06: nobody changes their own e-mail, password or active flag through this route. For a target who holds
 * `super_admin` or `manager`, an e-mail or password change, a deactivation or a reactivation is a pending four-eyes change
 * (RoleChangeService, APR-0012); every other target changes at once, tokens are revoked on a credential change or deactivation. A password chosen by someone else (created user, admin
 * password change) sets `must_change_password` (SEC-T053-04).
 */
class UserAdminService
{
    public function __construct(private readonly RoleChangeService $changes, private readonly AdminNotifier $notifier) {}

    /** @param array{role?: list<string>, active?: bool, q?: string} $filters */
    public function list(array $filters, int $limit): CursorPaginator
    {
        return User::query()
            ->with('roles:id,code')
            ->addSelect(['users.*', 'linked_crew_member_id' => DB::table('crew_members')->select('id')->whereColumn('crew_members.user_id', 'users.id')->limit(1)])
            ->when(! empty($filters['role']), fn (Builder $q) => $q->whereHas('roles', fn ($r) => $r->whereIn('roles.code', $filters['role'])->whereNull('roles.retired_at')))
            ->when(array_key_exists('active', $filters), fn (Builder $q) => $q->where('is_active', $filters['active']))
            ->when(($filters['q'] ?? '') !== '', function (Builder $q) use ($filters) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['q'])).'%';
                $q->where(fn ($w) => $w->whereRaw("lower(users.name) like ? escape '!'", [$like])->orWhereRaw("lower(users.email) like ? escape '!'", [$like]));
            })
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->cursorPaginate($limit);
    }

    public function find(string $id): User
    {
        return User::query()
            ->with('roles:id,code')
            ->addSelect(['users.*', 'linked_crew_member_id' => DB::table('crew_members')->select('id')->whereColumn('crew_members.user_id', 'users.id')->limit(1)])
            ->whereKey($id)
            ->firstOrFail();
    }

    /** @param array{name: string, email: string, password: string, phone?: ?string, department_id?: ?string, is_active?: bool} $data */
    public function create(User $actor, array $data): User
    {
        return DB::transaction(function () use ($actor, $data) {
            $user = new User;
            $user->fill(Arr::only($data, ['name', 'email', 'password', 'phone', 'department_id']));
            $user->is_active = $data['is_active'] ?? true;
            $user->must_change_password = true; // the admin chose the password (APR-0012)
            $user->save();

            AuditLogger::record('user.created', $user, null, ['isActive' => $user->is_active, 'departmentId' => $user->department_id]);
            // T-63 / SOD-17: every user creation tells the Manager and all Super Admins.
            $this->notifier->notifyOversight('user.created', [
                'targetUserId' => $user->id, 'targetName' => $user->name, 'actorUserId' => $actor->id, 'actorName' => $actor->name,
            ]);

            return $user;
        });
    }

    /**
     * @param  array{name?: string, email?: string, password?: string, phone?: ?string, department_id?: ?string, is_active?: bool, reason?: string}  $data
     * @return array{user: User, change: ?RoleChangeRequest, warnings: list<array<string, mixed>>}
     */
    public function update(User $actor, User $target, array $data): array
    {
        $emailChanged = isset($data['email']) && mb_strtolower($data['email']) !== mb_strtolower($target->email);
        $passwordGiven = isset($data['password']);
        $activeChanged = isset($data['is_active']) && (bool) $data['is_active'] !== (bool) $target->is_active;

        if ($actor->id === $target->id && ($emailChanged || $passwordGiven || $activeChanged)) {
            throw AdminProblem::ownRole();
        }

        return DB::transaction(function () use ($actor, $target, $data, $emailChanged, $passwordGiven, $activeChanged) {
            // Lock order roles, change, target (SEC-T053-05): the same as RoleChangeService::decide.
            $this->changes->lockPrivilegedRoles();
            $target = User::query()->whereKey($target->id)->lockForUpdate()->firstOrFail();
            $privileged = $this->changes->isPrivileged($target);
            $deactivating = $activeChanged && ! $data['is_active'];
            $reactivating = $activeChanged && $data['is_active'];
            $credentials = array_filter([
                'email' => $emailChanged ? mb_strtolower($data['email']) : null,
                'password' => $passwordGiven ? $data['password'] : null,
            ]);

            if ($privileged && (int) ($credentials !== []) + (int) $deactivating + (int) $reactivating > 1) {
                throw AdminProblem::validation('is_active', 'ONE_SENSITIVE_CHANGE', 'Ajukan satu perubahan sensitif per permintaan untuk Super Admin atau Manager.');
            }

            $plain = Arr::only($data, ['name', 'phone', 'department_id']);
            $before = Arr::only($target->only(['name', 'phone', 'department_id']), array_keys($plain));
            if ($plain !== []) {
                $target->fill($plain)->save();
                if ($before !== $plain) {
                    AuditLogger::record('user.updated', $target, $before, $plain);
                }
            }

            if ($privileged && ($credentials !== [] || $deactivating || $reactivating)) {
                $type = match (true) {
                    $deactivating => RoleChangeRequest::TYPE_DEACTIVATE,
                    $reactivating => RoleChangeRequest::TYPE_REACTIVATE,
                    default => RoleChangeRequest::TYPE_CREDENTIALS,
                };
                $reason = $data['reason'] ?? match ($type) {
                    RoleChangeRequest::TYPE_DEACTIVATE => 'Penonaktifan pengguna',
                    RoleChangeRequest::TYPE_REACTIVATE => 'Pengaktifan kembali pengguna',
                    default => 'Perubahan kredensial',
                };
                $result = $this->changes->requestPrivilegedUserChange($actor, $target, $type, $credentials, $reason);

                return ['user' => $target, 'change' => $result['change'], 'warnings' => $result['warnings']];
            }

            if ($activeChanged && ! $deactivating) {
                $target->forceFill(['is_active' => true])->save();
                AuditLogger::record('user.reactivated', $target, ['isActive' => false], ['isActive' => true]);
                // Symmetry with deactivation (QA-12): oversight hears about every reactivation, not only the privileged ones.
                $this->notifier->notifyOversight('user.reactivated', [
                    'targetUserId' => $target->id, 'targetName' => $target->name, 'actorUserId' => $actor->id, 'actorName' => $actor->name,
                ]);
            }
            if ($credentials !== []) {
                $target->fill($credentials);
                if ($passwordGiven) {
                    $target->forceFill(['must_change_password' => true]);
                }
                $target->save();
                AuditLogger::record('user.credentials_changed', $target, null, ['fields' => array_keys($credentials)]);
            }
            if ($deactivating) {
                $target->forceFill(['is_active' => false])->save();
                AuditLogger::record('user.deactivated', $target, ['isActive' => true], ['isActive' => false]);
            }
            if ($credentials !== [] || $deactivating) {
                TokenRevoker::revokeAll($target);
                $this->notifier->notifyOversight($deactivating ? 'user.deactivated' : 'user.credentials_changed', [
                    'targetUserId' => $target->id, 'targetName' => $target->name, 'actorUserId' => $actor->id, 'actorName' => $actor->name,
                ]);
            }

            return ['user' => $target, 'change' => null, 'warnings' => []];
        });
    }
}
