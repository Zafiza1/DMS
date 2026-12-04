<?php

namespace App\Domain\Identity\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasUuids;

    public const REQUESTER = 'requester';

    public const APPROVER = 'approver';

    public const PLANNER = 'planner';

    public const FLEET_COORDINATOR = 'fleet_coordinator';

    public const WAREHOUSE = 'warehouse';

    public const DRIVER = 'driver';

    public const ADMIN = 'admin';

    public const MANAGER = 'manager';

    public const AUDITOR = 'auditor';

    protected $fillable = ['code', 'name'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role');
    }
}
