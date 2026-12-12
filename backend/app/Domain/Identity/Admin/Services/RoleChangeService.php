<?php

namespace App\Domain\Identity\Admin\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Admin\Exceptions\AdminProblem;
use App\Domain\Identity\Auth\TokenRevoker;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Role and credential administration with four-eyes (SECURITY-PLAN 4.5, SOD-06/07/08/17; API-SPEC 5.9; APR-0011).
 *
 * - A change that touches `super_admin` or `manager` (grant or removal), and a password, e-mail or deactivation
 *   change of a target who holds one of them, is stored as a pending `role_change_requests` row and applies only
 *   when a different active Super Admin or an active Manager (`admin:role-confirm`) confirms it. The confirmer is
 *   never the requester (`CONFIRMATION_SAME_USER`) and never the target (`SOD_OWN_ROLE`).
 * - Every other role change applies at once, is audited and notifies Manager and Super Admins.
 * - Confirmation runs under row locks (the change, the target, the two privileged role rows), re-reads the actor
 *   with a fresh query (roles are memoised per User instance), re-validates the stored change against the current
 *   state and applies exactly once: a second confirmation finds `applied` and gets `ROLE_CHANGE_STALE`.
 * - `LAST_PRIVILEGED_ROLE` (at least two active Super Admins and two Managers) is a warning in setup mode and a
 *   409 after `dms:close-setup-mode`; it is checked on request and again on confirmation.
 * - `requires_confirmation`, `status`, `requested_by` and the decision columns are computed here, never from input.
 * - `payload` holds only allow-listed keys (`email`, `password_hash`), is never returned by the API and is
 *   cleared when the request leaves `pending`.
 */
class RoleChangeService
{
    public const PRIVILEGED = [Role::SUPER_ADMIN, Role::MANAGER];

    public const TTL_HOURS = 24;

    public function __construct(private readonly AdminNotifier $notifier) {}

    /**
     * `POST /admin/users/{id}/roles`.
     *
     * @param  list<string>  $add
     * @param  list<string>  $remove
     * @return array{change: RoleChangeRequest, applied: bool, warnings: list<array<string, mixed>>}
     */
    public function requestRoles(User $actor, User $target, array $add, array $remove, string $reason): array
    {
        $this->assertNotSelf($actor, $target);

        return DB::transaction(function () use ($actor, $target, $add, $remove, $reason) {
            $this->lockPrivilegedRoles();
            $target = $this->lockTarget($target->id);
            $this->expireDue($target->id);
            $this->assertNoPending($target);

            $held = $this->heldCodes($target);
            $add = array_values(array_diff($add, $held));
            $remove = array_values(array_intersect($remove, $held));
            if ($add === [] && $remove === []) {
                throw AdminProblem::noChange();
            }

            $privileged = array_intersect(array_merge($add, $remove), self::PRIVILEGED) !== [];
            $shortfall = $this->shortfalls($target, $remove, false);
            $warnings = $this->guardLastPrivileged($shortfall);

            $change = $this->newChange($actor, $target, RoleChangeRequest::TYPE_ROLES, $add, $remove, null, $reason, $privileged);
            AuditLogger::record('role.change_requested', $change, null, $this->auditShape($change));
            $this->auditWarnings($change, $warnings);

            if ($privileged) {
                $this->notifier->notifyOversight('role.change_requested', $this->notificationData($change, $target, $actor));

                return ['change' => $change, 'applied' => false, 'warnings' => $warnings];
            }

            $this->applyChange($change, $target, null);

            return ['change' => $change->refresh(), 'applied' => true, 'warnings' => $warnings];
        });
    }

    /**
     * Credential or deactivation change of a target who holds `super_admin` or `manager`: always pending.
     * The caller has already verified that the target is privileged; the new password is stored only as a hash.
     *
     * @param  array{email?: string, password?: string}  $fields
     * @return array{change: RoleChangeRequest, applied: bool, warnings: list<array<string, mixed>>}
     */
    public function requestPrivilegedUserChange(User $actor, User $target, string $type, array $fields, string $reason): array
    {
        $this->assertNotSelf($actor, $target);

        return DB::transaction(function () use ($actor, $target, $type, $fields, $reason) {
            $this->lockPrivilegedRoles();
            $target = $this->lockTarget($target->id);
            $this->expireDue($target->id);
            $this->assertNoPending($target);

            $payload = null;
            $warnings = [];
            if ($type === RoleChangeRequest::TYPE_CREDENTIALS) {
                $payload = [];
                if (isset($fields['email'])) {
                    $payload['email'] = $fields['email'];
                }
                if (isset($fields['password'])) {
                    $payload['password_hash'] = Hash::make($fields['password']);
                }
                if ($payload === []) {
                    throw AdminProblem::validation('email', 'NO_CHANGE', 'Tidak ada perubahan kredensial.');
                }
            } else {
                $warnings = $this->guardLastPrivileged($this->shortfalls($target, [], true));
            }

            $change = $this->newChange($actor, $target, $type, [], [], $payload, $reason, true);
            AuditLogger::record('role.change_requested', $change, null, $this->auditShape($change));
            $this->auditWarnings($change, $warnings);
            $this->notifier->notifyOversight('role.change_requested', $this->notificationData($change, $target, $actor));

            return ['change' => $change, 'applied' => false, 'warnings' => $warnings];
        });
    }

    /** `POST /admin/role-changes/{id}/confirm`. */
    public function confirm(User $actor, string $changeId): RoleChangeRequest
    {
        return $this->decide($actor, $changeId, true);
    }

    /** `POST /admin/role-changes/{id}/reject`. */
    public function reject(User $actor, string $changeId): RoleChangeRequest
    {
        return $this->decide($actor, $changeId, false);
    }

    /** `POST /admin/role-changes/{id}/cancel`: the requester only. */
    public function cancel(User $actor, string $changeId): RoleChangeRequest
    {
        [$change, $expired] = DB::transaction(function () use ($actor, $changeId) {
            $change = RoleChangeRequest::whereKey($changeId)->lockForUpdate()->firstOrFail();
            if ($change->requested_by !== $actor->id) {
                throw AdminProblem::forbidden();
            }
            if ($change->status !== RoleChangeRequest::STATUS_PENDING) {
                throw AdminProblem::stale();
            }
            if ($change->expires_at->isPast()) {
                $this->markExpired($change);

                return [$change, true];
            }

            $change->forceFill(['status' => RoleChangeRequest::STATUS_CANCELLED, 'decided_by' => $actor->id, 'decided_at' => now(), 'payload' => null])->save();
            AuditLogger::record('role.cancelled', $change, null, $this->auditShape($change));
            $this->notifier->notifyOversight('role.cancelled', $this->notificationData($change, $change->target, $actor));

            return [$change, false];
        });

        if ($expired) {
            throw AdminProblem::stale();
        }

        return $change;
    }

    /** Marks pending changes past `expires_at` as expired (job and on-demand). Returns how many. */
    public function expireDue(?string $targetUserId = null): int
    {
        $count = 0;
        RoleChangeRequest::query()
            ->where('status', RoleChangeRequest::STATUS_PENDING)
            ->where('expires_at', '<=', now())
            ->when($targetUserId, fn ($q) => $q->where('target_user_id', $targetUserId))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->each(function (RoleChangeRequest $change) use (&$count) {
                $this->markExpired($change);
                $count++;
            });

        return $count;
    }

    private function decide(User $actor, string $changeId, bool $confirm): RoleChangeRequest
    {
        [$change, $expired] = DB::transaction(function () use ($actor, $changeId, $confirm) {
            $this->lockPrivilegedRoles();
            $change = RoleChangeRequest::whereKey($changeId)->lockForUpdate()->firstOrFail();
            $actor = User::findOrFail($actor->id); // fresh instance: roles are memoised per User object (T-049 review)

            if (! $actor->is_active || ! $actor->hasPermission('admin:role-confirm')) {
                throw AdminProblem::forbidden();
            }
            if ($actor->id === $change->target_user_id) {
                throw AdminProblem::ownRole();
            }
            if ($actor->id === $change->requested_by) {
                throw AdminProblem::sameUser();
            }
            if ($change->status !== RoleChangeRequest::STATUS_PENDING) {
                throw AdminProblem::stale();
            }
            if ($change->expires_at->isPast()) {
                $this->markExpired($change);

                return [$change, true];
            }

            $target = $this->lockTarget($change->target_user_id);

            if (! $confirm) {
                $change->forceFill(['status' => RoleChangeRequest::STATUS_REJECTED, 'decided_by' => $actor->id, 'decided_at' => now(), 'payload' => null])->save();
                AuditLogger::record('role.rejected', $change, null, $this->auditShape($change));
                $this->notifier->notifyOversight('role.rejected', $this->notificationData($change, $target, $actor));

                return [$change, false];
            }

            $warnings = $this->revalidate($change, $target);
            $this->auditWarnings($change, $warnings);
            AuditLogger::record('role.confirmed', $change, null, $this->auditShape($change) + ['confirmedBy' => $actor->id]);
            $this->applyChange($change, $target, $actor);

            return [$change->refresh(), false];
        });

        if ($expired) {
            throw AdminProblem::stale();
        }

        return $change;
    }

    /**
     * The stored change must still make sense against the current state (the state may have moved since the request).
     *
     * @return list<array<string, mixed>> setup-mode warnings
     */
    private function revalidate(RoleChangeRequest $change, User $target): array
    {
        $requester = User::find($change->requested_by);
        if ($requester === null || ! $requester->is_active || ! $requester->hasPermission('admin:roles')) {
            throw AdminProblem::stale('Pemohon perubahan ini sudah tidak berhak mengajukannya.');
        }

        $held = $this->heldCodes($target);

        switch ($change->change_type) {
            case RoleChangeRequest::TYPE_ROLES:
                $add = (array) $change->add_roles;
                $remove = (array) $change->remove_roles;
                if (array_intersect($add, $held) !== [] || array_diff($remove, $held) !== []) {
                    throw AdminProblem::stale();
                }

                return $this->guardLastPrivileged($this->shortfalls($target, $remove, false));

            case RoleChangeRequest::TYPE_DEACTIVATE:
                if (! $target->is_active) {
                    throw AdminProblem::stale();
                }

                return $this->guardLastPrivileged($this->shortfalls($target, [], true));

            default: // credentials
                $email = $change->payload['email'] ?? null;
                if ($email !== null && User::where('email', $email)->whereKeyNot($target->id)->exists()) {
                    throw AdminProblem::stale('Alamat e-mail sudah dipakai pengguna lain.');
                }

                return [];
        }
    }

    private function applyChange(RoleChangeRequest $change, User $target, ?User $decider): void
    {
        $payload = (array) $change->payload;

        switch ($change->change_type) {
            case RoleChangeRequest::TYPE_ROLES:
                $codes = array_merge((array) $change->add_roles, (array) $change->remove_roles);
                $roles = Role::whereIn('code', $codes)->get()->keyBy('code')->toBase();
                if ((array) $change->remove_roles !== []) {
                    $target->roles()->detach($roles->only((array) $change->remove_roles)->pluck('id')->all());
                }
                foreach ((array) $change->add_roles as $code) {
                    $target->roles()->attach($roles[$code]->id, [
                        'granted_at' => now(),
                        'granted_by' => $change->requested_by,
                        'role_change_request_id' => $change->id,
                    ]);
                }
                break;

            case RoleChangeRequest::TYPE_DEACTIVATE:
                $target->forceFill(['is_active' => false])->save();
                AuditLogger::record('user.deactivated', $target, ['isActive' => true], ['isActive' => false]);
                break;

            default:
                if (isset($payload['email'])) {
                    $target->forceFill(['email' => $payload['email']]);
                }
                if (isset($payload['password_hash'])) {
                    $target->forceFill(['password' => $payload['password_hash']]); // already a hash: the `hashed` cast keeps it
                }
                $target->save();
                // Field names only, never values (SECURITY-PLAN 8.1). `mustChangePassword` is reported to the caller;
                // enforcing it at login needs a users column (T-052 follow-up).
                $fields = array_map(fn ($key) => $key === 'password_hash' ? 'password' : $key, array_keys($payload));
                AuditLogger::record('user.credentials_changed', $target, null, ['fields' => $fields]);
        }

        $change->forceFill([
            'status' => RoleChangeRequest::STATUS_APPLIED,
            'decided_by' => $decider?->id,
            'decided_at' => now(),
            'payload' => null,
        ])->save();

        $target->unsetRelation('roles');
        TokenRevoker::revokeAll($target);

        AuditLogger::record('role.applied', $change, null, $this->auditShape($change));
        $actor = $decider ?? User::find($change->requested_by);
        $this->notifier->notifyOversight('role.applied', $this->notificationData($change, $target, $actor));
    }

    private function markExpired(RoleChangeRequest $change): void
    {
        $change->forceFill(['status' => RoleChangeRequest::STATUS_EXPIRED, 'payload' => null])->save();
        AuditLogger::record('role.expired', $change, null, $this->auditShape($change));
        $this->notifier->notifyOversight('role.expired', $this->notificationData($change, $change->target, null));
    }

    /**
     * @param  list<string>  $add
     * @param  list<string>  $remove
     * @param  array<string, string>|null  $payload
     */
    private function newChange(User $actor, User $target, string $type, array $add, array $remove, ?array $payload, string $reason, bool $requiresConfirmation): RoleChangeRequest
    {
        $change = new RoleChangeRequest;
        $change->fill([
            'target_user_id' => $target->id,
            'add_roles' => $add,
            'remove_roles' => $remove,
            'change_type' => $type,
            'payload' => $payload,
            'reason' => mb_substr($reason, 0, 255),
            'expires_at' => now()->addHours(self::TTL_HOURS),
        ]);
        $change->forceFill([
            'requested_by' => $actor->id,
            'requires_confirmation' => $requiresConfirmation,
            'status' => RoleChangeRequest::STATUS_PENDING,
        ])->save();

        return $change;
    }

    private function assertNotSelf(User $actor, User $target): void
    {
        if ($actor->id === $target->id) {
            throw AdminProblem::ownRole();
        }
    }

    private function assertNoPending(User $target): void
    {
        $pending = RoleChangeRequest::where('target_user_id', $target->id)->where('status', RoleChangeRequest::STATUS_PENDING)->value('id');
        if ($pending !== null) {
            throw AdminProblem::pendingExists($pending);
        }
    }

    /** Serialises every change that can move the Super Admin or Manager head-count (a no-op on SQLite). */
    private function lockPrivilegedRoles(): void
    {
        Role::whereIn('code', self::PRIVILEGED)->orderBy('code')->lockForUpdate()->get();
    }

    private function lockTarget(string $id): User
    {
        return User::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /** @return list<string> active role codes held now, read from the database (not the memoised relation) */
    public function heldCodes(User $user): array
    {
        return $user->roles()->whereNull('roles.retired_at')->whereIn('roles.code', Role::ACTIVE)->pluck('roles.code')->all();
    }

    public function isPrivileged(User $user): bool
    {
        return array_intersect($this->heldCodes($user), self::PRIVILEGED) !== [];
    }

    private function activeHolders(string $code): int
    {
        return User::query()->where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('roles.code', $code)->whereNull('roles.retired_at'))
            ->count();
    }

    /**
     * Privileged roles that would drop below two active holders. Only a change that really removes an active holder counts.
     *
     * @param  list<string>  $remove  role codes the target would lose
     * @return list<string>
     */
    private function shortfalls(User $target, array $remove, bool $deactivate): array
    {
        if (! $target->is_active) {
            return [];
        }
        $held = $this->heldCodes($target);
        $losing = $deactivate ? $held : array_intersect($remove, $held);
        $short = [];
        foreach (array_intersect($losing, self::PRIVILEGED) as $code) {
            if ($this->activeHolders($code) - 1 < 2) {
                $short[] = $code;
            }
        }

        return $short;
    }

    /**
     * SOD-08: a hard 409 after `dms:close-setup-mode`, a warning before.
     *
     * @param  list<string>  $short
     * @return list<array<string, mixed>>
     */
    private function guardLastPrivileged(array $short): array
    {
        if ($short === []) {
            return [];
        }
        if (SetupMode::isClosed()) {
            throw AdminProblem::lastPrivileged($short[0]);
        }

        return [[
            'code' => 'LAST_PRIVILEGED_ROLE',
            'severity' => 'warning',
            'message' => 'Minimal dua Super Admin dan dua Manager aktif harus tersisa (mode penyiapan: hanya peringatan).',
            'roles' => $short,
        ]];
    }

    /** @param list<array<string, mixed>> $warnings */
    private function auditWarnings(RoleChangeRequest $change, array $warnings): void
    {
        foreach ($warnings as $warning) {
            AuditLogger::record('role.setup_warning', $change, null, ['code' => $warning['code'], 'roles' => $warning['roles']]);
        }
    }

    /** @return array<string, mixed> never contains payload values */
    private function auditShape(RoleChangeRequest $change): array
    {
        return [
            'changeType' => $change->change_type,
            'targetUserId' => $change->target_user_id,
            'addRoles' => (array) $change->add_roles,
            'removeRoles' => (array) $change->remove_roles,
            'requiresConfirmation' => (bool) $change->requires_confirmation,
            'status' => $change->status,
        ];
    }

    /** @return array<string, mixed> */
    private function notificationData(RoleChangeRequest $change, ?User $target, ?User $actor): array
    {
        return [
            'changeId' => $change->id,
            'changeType' => $change->change_type,
            'targetUserId' => $change->target_user_id,
            'targetName' => $target?->name,
            'actorUserId' => $actor?->id,
            'actorName' => $actor?->name,
            'addRoles' => (array) $change->add_roles,
            'removeRoles' => (array) $change->remove_roles,
            'reason' => $change->reason,
            'status' => $change->status,
        ];
    }
}
