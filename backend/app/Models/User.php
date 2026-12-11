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
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    /** A retired role (`retired_at` set) never counts: it contributes no role and no permission. */
    public function hasRole(string $code): bool
    {
        return $this->roles->contains(fn (Role $role) => $role->code === $code && ! $role->isRetired());
    }

    public function hasAnyRole(array $codes): bool
    {
        return $this->roles->contains(fn (Role $role) => in_array($role->code, $codes, true) && ! $role->isRetired());
    }

    /** Permission held through any active (non-retired) role; read from the role tables, never from a token. */
    public function hasPermission(string $code): bool
    {
        $roles = $this->roles->reject(fn (Role $role) => $role->isRetired());
        $roles->loadMissing('permissions');

        return $roles->contains(fn (Role $role) => $role->permissions->contains('code', $code));
    }
}
