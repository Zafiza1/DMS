<?php

namespace App\Models;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Rbac\PermissionCatalogue;
use App\Models\Concerns\StoresDateTimesInUtc;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'username', 'email', 'password', 'department_id', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** Permissions that restrict their holder instead of granting something: another person has to approve first. */
    private const REQUEST_APPROVAL = 'request:needs-approval';

    private const READINESS_APPROVAL = 'readiness:needs-approval';

    private const RESTRICTIONS = [self::REQUEST_APPROVAL, self::READINESS_APPROVAL];

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    use StoresDateTimesInUtc;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'is_primary_super_admin' => 'boolean',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role')->withPivot(['granted_at', 'granted_by', 'role_change_request_id']);
    }

    /**
     * Only an active role counts: its code is in Role::ACTIVE and `retired_at` is null. A retired code on an
     * unseeded database, an unknown code or a role with a stale grant contributes no role and no permission.
     *
     * @return Collection<int, Role>
     */
    private function activeRoles()
    {
        return $this->roles->filter(fn (Role $role) => in_array($role->code, Role::ACTIVE, true) && ! $role->isRetired());
    }

    public function hasRole(string $code): bool
    {
        return $this->activeRoles()->contains('code', $code);
    }

    public function hasAnyRole(array $codes): bool
    {
        return $this->activeRoles()->contains(fn (Role $role) => in_array($role->code, $codes, true));
    }

    /** Per-user deviation from the role defaults (APR-0018): `effect` is `grant` or `revoke`. */
    public function permissionOverrides(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission_overrides')->withPivot(['effect', 'granted_by', 'created_at']);
    }

    /** The first Super Admin (APR-0018): every web permission, locked against admin changes. */
    public function isPrimarySuperAdmin(): bool
    {
        return (bool) $this->is_primary_super_admin && $this->hasRole(Role::SUPER_ADMIN);
    }

    /**
     * Effective permission codes (APR-0018): the defaults of the active roles, plus the user's `grant` overrides,
     * minus the `revoke` overrides, limited to the codes of the user's channel(s). No active role means nothing.
     * Read from the tables, never from a token.
     *
     * @return list<string>
     */
    public function permissionCodes(): array
    {
        $roles = $this->activeRoles();
        if ($roles->isEmpty()) {
            return [];
        }
        $allowed = $roles->pluck('channel')->unique()
            ->flatMap(fn (?string $channel) => PermissionCatalogue::forChannel($channel === 'field' ? 'field' : 'web'))
            ->unique()->all();
        // The primary Super Admin holds every web permission (APR-0018 amendment); per-record separation of duties
        // (own plan, own role, own request) is still enforced by the policies and services.
        if ($this->isPrimarySuperAdmin()) {
            return array_values(array_diff(PermissionCatalogue::forChannel('web'), self::RESTRICTIONS));
        }

        $roles->loadMissing('permissions');
        $codes = $roles->flatMap(fn (Role $role) => $role->permissions->pluck('code'))->unique()->flip()->all();
        $this->loadMissing('permissionOverrides');
        foreach ($this->permissionOverrides as $override) {
            if ($override->pivot->effect === 'grant') {
                $codes[$override->code] = true;
            } else {
                unset($codes[$override->code]);
            }
        }

        if ($this->hasRole(Role::SUPER_ADMIN)) {
            $codes = array_diff_key($codes, array_flip(self::RESTRICTIONS));
        }

        return array_values(array_intersect(array_keys($codes), $allowed));
    }

    /** Do this user's submitted requests wait for a Supervisor? */
    public function needsRequestApproval(): bool
    {
        return $this->isRestrictedBy(self::REQUEST_APPROVAL);
    }

    /** Do this user's plans and plan changes wait for a Manager? Never for a Super Admin (owner decision 2026-12-29). */
    public function needsPlanApproval(): bool
    {
        return ! $this->hasRole(Role::SUPER_ADMIN);
    }

    /** Do the trips of plans this user submitted need a loading check by somebody else before they start? */
    public function needsReadinessApproval(): bool
    {
        return $this->isRestrictedBy(self::READINESS_APPROVAL);
    }

    /**
     * Never true for a Super Admin. A restriction that is not seeded yet (between deploy and seeding) applies to
     * everybody else, and so does any restriction to a user who has lost all roles: neither can open anything.
     */
    private function isRestrictedBy(string $code): bool
    {
        if ($this->hasRole(Role::SUPER_ADMIN)) {
            return false;
        }

        $codes = $this->permissionCodes();

        return $codes === [] || in_array($code, $codes, true) || Permission::query()->where('code', $code)->doesntExist();
    }

    public function hasPermission(string $code): bool
    {
        return in_array($code, $this->permissionCodes(), true);
    }

    /** A login name for a row created without one: the e-mail local part, else `user`, with a numeric suffix on a clash. */
    public static function freeUsername(?string $seed): string
    {
        $base = substr(preg_replace('/[^a-z0-9._-]/', '', mb_strtolower(explode('@', trim((string) $seed))[0])) ?? '', 0, 50);
        $base = strlen($base) >= 3 ? $base : 'user'.$base;
        $name = $base;
        for ($i = 2; static::query()->whereRaw('lower(username) = ?', [$name])->exists(); $i++) {
            $name = $base.$i;
        }

        return $name;
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (($user->username ?? '') === '') {
                $user->username = static::freeUsername($user->email);
            } else {
                $user->username = mb_strtolower(trim($user->username));
            }
        });
    }
}
