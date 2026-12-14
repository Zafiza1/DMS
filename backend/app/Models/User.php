<?php

namespace App\Models;

use App\Domain\Identity\Models\Department;
use App\Domain\Identity\Models\Role;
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

#[Fillable(['name', 'email', 'password', 'department_id', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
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

    /** Permission held through any active role; read from the role tables, never from a token. */
    public function hasPermission(string $code): bool
    {
        $roles = $this->activeRoles();
        $roles->loadMissing('permissions');

        return $roles->contains(fn (Role $role) => $role->permissions->contains('code', $code));
    }
}
